<?php
declare(strict_types=1);

/** Business Hub foundation. No DDL or payment activity during HTTP requests. */
function iw_bh_date(string $value): ?DateTimeImmutable {
    $tz = new DateTimeZone('Africa/Lagos');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function iw_bh_obligation_state(array $row, string $today): string {
    $state = (string)($row['state'] ?? '');
    if (empty($row['verified_at'])) return 'unverified';
    if ($state === 'filed' || $state === 'exempt') return $state;
    if (in_array($state, ['paid','processing','submitted'], true)) return 'processing';
    if ($state !== 'outstanding') return 'unverified';
    $due = iw_bh_date((string)($row['due_on'] ?? ''));
    $now = iw_bh_date($today);
    if (!$due || !$now) return 'unverified';
    if ($due < $now) return 'overdue';
    return $due <= $now->modify('+60 days') ? 'due_soon' : 'upcoming';
}

function iw_bh_portfolio_state(array $company, array $obligations, string $today): string {
    if (($company['review_state'] ?? '') !== 'verified') return 'unverified';
    $states = array_map(static fn(array $r): string => iw_bh_obligation_state($r, $today), $obligations);
    foreach (['overdue','due_soon','processing','unverified'] as $priority) {
        if (in_array($priority, $states, true)) return $priority;
    }
    // A verified identity is not proof of complete filing history.
    if (!$states || empty($company['history_verified_at'])) return 'unverified';
    return 'up_to_date';
}

function iw_bh_clean_company(array $input): array {
    $name = trim((string)($input['name'] ?? ''));
    $number = strtoupper(trim((string)($input['registration_number'] ?? '')));
    $number = preg_replace('/[ -]+/', '', $number) ?? '';
    $type = (string)($input['entity_type'] ?? '');
    if ($name === '' || mb_strlen($name) > 200 || preg_match('/[[:cntrl:]]/u', $name)) {
        throw new InvalidArgumentException('Enter the registered business name (up to 200 characters).');
    }
    if (!preg_match('/^[A-Z0-9]{2,40}$/D', $number)) {
        throw new InvalidArgumentException('Enter a valid registration number.');
    }
    if (!in_array($type, ['business_name','limited_company','incorporated_trustees','other'], true)) {
        throw new InvalidArgumentException('Select a business type.');
    }
    $registered = (string)($input['registered_on'] ?? '');
    $date = iw_bh_date($registered);
    $today = new DateTimeImmutable('today', new DateTimeZone('Africa/Lagos'));
    if (!$date || $date > $today || $date->format('Y') < '1900') {
        throw new InvalidArgumentException('Enter a valid registration date.');
    }
    return ['name'=>$name,'registration_number'=>$number,'entity_type'=>$type,'registered_on'=>$registered];
}

function iw_bh_require_client(array $user): int {
    if (($user['role'] ?? '') !== 'client' || (int)($user['id'] ?? 0) <= 0) {
        throw new RuntimeException('Access denied.', 403);
    }
    return (int)$user['id'];
}

function iw_bh_schema_ready(): bool {
    return schema_table_exists('bh_companies') && schema_table_exists('bh_obligations')
        && schema_table_exists('bh_documents') && schema_table_exists('bh_events');
}

function iw_bh_list(array $user): array {
    $client = iw_bh_require_client($user);
    return db_all('SELECT * FROM bh_companies WHERE client_id=:client ORDER BY name,id', ['client'=>$client]);
}

function iw_bh_company(array $user, int $id): ?array {
    return db_one('SELECT * FROM bh_companies WHERE id=:id AND client_id=:client LIMIT 1',
        ['id'=>$id,'client'=>iw_bh_require_client($user)]);
}

function iw_bh_obligations(array $user, int $id): array {
    if (!iw_bh_company($user,$id)) throw new RuntimeException('Business not found.',404);
    return db_all('SELECT o.* FROM bh_obligations o JOIN bh_companies c ON c.id=o.company_id
        WHERE c.id=:id AND c.client_id=:client ORDER BY o.filing_year DESC',
        ['id'=>$id,'client'=>iw_bh_require_client($user)]);
}

function iw_bh_add_company(array $user, array $input): int {
    $client = iw_bh_require_client($user);
    $data = iw_bh_clean_company($input);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $params = $data + ['client'=>$client];
        // Never overwrite reviewed records on a repeated submission.
        db_execute('INSERT INTO bh_companies (client_id,name,registration_number,entity_type,registered_on)
            VALUES (:client,:name,:registration_number,:entity_type,:registered_on)
            ON DUPLICATE KEY UPDATE id=id', $params);
        $row = db_one('SELECT id FROM bh_companies WHERE client_id=:client AND entity_type=:type AND registration_number=:number',
            ['client'=>$client,'type'=>$data['entity_type'],'number'=>$data['registration_number']]);
        if (!$row) throw new RuntimeException('Could not save business.');
        $id=(int)$row['id'];
        db_execute("INSERT INTO bh_events (company_id,actor_id,event_key,detail)
            VALUES (:id,:actor,'onboarded','Customer submitted company identity for review')
            ON DUPLICATE KEY UPDATE id=id", ['id'=>$id,'actor'=>$client]);
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function iw_bh_schema(): void {
    if (!iworks_schema_mutation_allowed()) throw new RuntimeException('Controlled migration required.');
    // All tables additive. No updates to existing portal users, jobs or invoices.
    db_execute("CREATE TABLE IF NOT EXISTS bh_companies (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        client_id INT UNSIGNED NOT NULL,
        name VARCHAR(200) NOT NULL,
        registration_number VARCHAR(40) NOT NULL,
        entity_type VARCHAR(32) NOT NULL,
        jurisdiction CHAR(2) NOT NULL DEFAULT 'NG',
        registered_on DATE NOT NULL,
        source VARCHAR(24) NOT NULL DEFAULT 'customer',
        formation_job_id INT UNSIGNED NULL,
        review_state VARCHAR(24) NOT NULL DEFAULT 'pending',
        verified_by INT UNSIGNED NULL,
        verified_at DATETIME NULL,
        history_verified_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY bh_owner_registration (client_id,entity_type,registration_number),
        UNIQUE KEY bh_formation_job (formation_job_id),
        KEY bh_review (review_state,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_obligations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        company_id INT UNSIGNED NOT NULL,
        filing_year SMALLINT UNSIGNED NOT NULL,
        due_on DATE NULL,
        state VARCHAR(24) NOT NULL DEFAULT 'unknown',
        deadline_source VARCHAR(255) NULL,
        verified_by INT UNSIGNED NULL,
        verified_at DATETIME NULL,
        filed_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY bh_company_year (company_id,filing_year),
        KEY bh_due_state (state,due_on),
        CONSTRAINT bh_obligation_company FOREIGN KEY (company_id) REFERENCES bh_companies(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_documents (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        company_id INT UNSIGNED NOT NULL,
        obligation_id INT UNSIGNED NULL,
        uploaded_by INT UNSIGNED NOT NULL,
        kind VARCHAR(32) NOT NULL,
        storage_key VARCHAR(64) NOT NULL,
        original_name VARCHAR(200) NOT NULL,
        mime VARCHAR(64) NOT NULL,
        byte_size INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY bh_doc_storage (storage_key),
        KEY bh_doc_company (company_id,id),
        CONSTRAINT bh_document_company FOREIGN KEY (company_id) REFERENCES bh_companies(id),
        CONSTRAINT bh_document_obligation FOREIGN KEY (obligation_id) REFERENCES bh_obligations(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_events (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        company_id INT UNSIGNED NOT NULL,
        actor_id INT UNSIGNED NOT NULL,
        event_key VARCHAR(100) NOT NULL,
        detail VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY bh_event_key (company_id,event_key),
        CONSTRAINT bh_event_company FOREIGN KEY (company_id) REFERENCES bh_companies(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if (!iw_bh_schema_ready()) throw new RuntimeException('Business Hub tables not ready.');
}

/** Resolve a private storage directory outside the cPanel public_html tree.
 * Non-cPanel installations must configure files.business_hub_private_dir.
 */
function iw_bh_storage(bool $create=false): string {
    $project=realpath(dirname(__DIR__));
    if (!$project) throw new RuntimeException('Private storage unavailable.');
    $public=null;
    for ($p=$project; dirname($p)!==$p; $p=dirname($p)) {
        if (basename($p)==='public_html') { $public=$p; break; }
    }
    $configured=(string)(app_config()['files']['business_hub_private_dir'] ?? '');
    if ($configured==='') {
        if (!$public) throw new RuntimeException('Private storage needs configuration.');
        $configured=dirname($public).'/iworks-private/business-hub';
    }
    if (!str_starts_with($configured,'/') || preg_match('~(?:^|/)\.\.?(/|$)~',$configured)) {
        throw new RuntimeException('Invalid private storage configuration.');
    }
    // In CLI DOCUMENT_ROOT is usually empty. realpath('') resolves cwd,
    // incorrectly treating the cPanel home directory as a public web root.
    $documentRoot=trim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $docroot=PHP_SAPI !== 'cli' && $documentRoot !== '' ? realpath($documentRoot) : false;
    $forbidden=array_filter([$project,$public,$docroot ?: null]);
    foreach ($forbidden as $dir) {
        if ($configured===$dir || str_starts_with($configured,$dir.'/')) throw new RuntimeException('Private storage must be outside the website.');
    }
    if (!is_dir($configured) && $create && !mkdir($configured,0700,true) && !is_dir($configured)) {
        throw new RuntimeException('Private storage unavailable.');
    }
    $real=realpath($configured);
    if (!$real || !is_dir($real) || is_link($configured)) throw new RuntimeException('Private storage unavailable.');
    foreach ($forbidden as $dir) {
        if ($real===$dir || str_starts_with($real,$dir.'/')) throw new RuntimeException('Private storage must be outside the website.');
    }
    if ($create && !chmod($real,0700)) throw new RuntimeException('Private storage permissions unavailable.');
    return $real;
}

function iw_bh_document_kinds(): array {
    return ['certificate'=>'Registration certificate','status_report'=>'CAC status report','memorandum'=>'Memorandum and articles','annual_return'=>'Annual return evidence','other'=>'Other corporate document'];
}

function iw_bh_documents(array $user,int $id): array {
    if (!iw_bh_company($user,$id)) throw new RuntimeException('Business not found.',404);
    return db_all('SELECT d.id,d.kind,d.original_name,d.byte_size,d.created_at,d.obligation_id FROM bh_documents d
        JOIN bh_companies c ON c.id=d.company_id WHERE c.id=:id AND c.client_id=:client ORDER BY d.id DESC',
        ['id'=>$id,'client'=>iw_bh_require_client($user)]);
}

function iw_bh_upload_document(array $user,int $id,string $kind,array $file): void {
    $client=iw_bh_require_client($user);
    if (!iw_bh_company($user,$id)) throw new RuntimeException('Business not found.',404);
    if (!isset(iw_bh_document_kinds()[$kind])) throw new InvalidArgumentException('Select a document type.');
    $tmp=(string)($file['tmp_name'] ?? '');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Select a valid document.');
    }
    $size=filesize($tmp);
    if (!$size || $size>min(max_upload_size(),10*1024*1024)) throw new InvalidArgumentException('Documents must be 10 MB or smaller.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$mime] ?? null;
    if (!$ext || ($ext!=='pdf' && @getimagesize($tmp)===false)) {
        throw new InvalidArgumentException('Upload a PDF, PNG or JPEG document.');
    }
    $root=iw_bh_storage(true);
    $key=bin2hex(random_bytes(24)).'.'.$ext;
    $path=$root.'/'.$key;
    // Keep only a safe display filename; never trust it for paths or headers.
    $name=pathinfo(basename((string)($file['name'] ?? 'document')),PATHINFO_FILENAME);
    $name=trim(preg_replace('/[^A-Za-z0-9 _.-]/','_',$name) ?? '', ' .');
    $name=substr($name ?: 'document',0,160).'.'.$ext;
    if (!move_uploaded_file($tmp,$path)) throw new RuntimeException('Could not save document.');
    $pdo=db();
    try {
        $pdo->beginTransaction();
        if(!db_one('SELECT id FROM bh_companies WHERE id=:id AND client_id=:client FOR UPDATE',['id'=>$id,'client'=>$client]))throw new RuntimeException('Business not found.',404);
        if (!chmod($path,0600)) throw new RuntimeException('Could not protect document.');
        db_execute('INSERT INTO bh_documents (company_id,uploaded_by,kind,storage_key,original_name,mime,byte_size)
            VALUES (:id,:actor,:kind,:storage,:name,:mime,:size)',
            ['id'=>$id,'actor'=>$client,'kind'=>$kind,'storage'=>$key,'name'=>$name,'mime'=>$mime,'size'=>$size]);
        $pdo->commit();
    } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); @unlink($path); throw $e; }
}

function iw_bh_resolve_document(array $user,int $id): array {
    if(($user['role']??'')==='admin'&&(int)($user['id']??0)>0){
        $row=db_one('SELECT * FROM bh_documents WHERE id=:id LIMIT 1',['id'=>$id]);
    }else{
        $client=iw_bh_require_client($user);
        $row=db_one('SELECT d.* FROM bh_documents d JOIN bh_companies c ON c.id=d.company_id WHERE d.id=:id AND c.client_id=:client LIMIT 1',['id'=>$id,'client'=>$client]);
    }
    if (!$row || !preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/D',(string)$row['storage_key'])) {
        throw new RuntimeException('Document not found.',404);
    }
    $root=iw_bh_storage();
    $path=realpath($root.'/'.$row['storage_key']);
    if (!$path || !str_starts_with($path,$root.'/') || !is_file($path)
        || !in_array($row['mime'],['application/pdf','image/jpeg','image/png'],true)) {
        throw new RuntimeException('Document not found.',404);
    }
    return ['path'=>$path,'name'=>(string)$row['original_name'],'mime'=>(string)$row['mime']];
}
