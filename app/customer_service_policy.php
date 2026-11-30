<?php
declare(strict_types=1);

/**
 * The single public/customer product policy.
 *
 * Operational services and historic invoices retain their real IDs and
 * original prices; this function only shapes NEW, published customer offers.
 * Admin and agent service management must continue to read the unmodified
 * list_services()/get_service() records.
 */
/**
 * Pricing market for listings is only a hint for anonymous visitors. A signed
 * in client's country is authoritative at invoice creation; IP headers never
 * authorize a lower rate or a payment currency.
 */
function iworks_catalogue_market_currency(): string
{
    $user = function_exists('current_user') ? current_user() : null;
    if (is_array($user) && ($user['role'] ?? '') === 'client'
        && function_exists('iworks_client_country_currency')) {
        return iworks_client_country_currency($user) ?: 'NGN';
    }
    $hint = function_exists('iw_chat_country_code') ? (string)iw_chat_country_code() : '';
    if ($hint === '') {
        foreach (['GEOIP_COUNTRY_CODE','MM_COUNTRY_CODE','HTTP_CF_IPCOUNTRY'] as $key) {
            $candidate = strtoupper(trim((string)($_SERVER[$key] ?? '')));
            if (preg_match('/^[A-Z]{2}$/D', $candidate) && !in_array($candidate,['XX','ZZ'],true)) {
                $hint=$candidate;break;
            }
        }
    }
    return $hint !== '' && !in_array($hint, ['NG','XX','ZZ','T1'], true) ? 'USD' : 'NGN';
}

function iworks_customer_published_service(array $service): ?array
{
    $slug = strtolower(trim((string)($service['slug'] ?? '')));
    $name = trim((string)($service['name'] ?? ''));
    if ($slug === '' || $name === '') return null;
    if (isset($service['is_active']) && (int)$service['is_active'] !== 1) return null;
    if (isset($service['is_public']) && (int)$service['is_public'] !== 1) return null;
    // Presentation-only catalogue child. Never eligible for generic invoices.
    if ($slug === 'cac-business-name') {
        $service['_iworks_checkout_mode'] = 'cac';
        $service['_iworks_registration_type'] = 'business';
        return $service;
    }


    // Historical BN records remain intact for prior orders, but CAC BN and
    // Nigerian private Ltd are now one canonical registration product.
    if (in_array($slug, [
        'business-name-registration',
        'business-name-registration-cac-nigeria',
        'custom-service-system',
        'launch-a-company-package',
        // Legacy SCUML variants stay in the database for historical orders,
        // but the only customer-facing offer is scuml-document-support.
        'scuml-business-name-document-support',
        'scuml-company-document-support',
    ], true)) return null;

    $normalized = strtolower($name);
    if ($normalized === 'launch a company package'
        || ($normalized === 'custom service' && (float)($service['price'] ?? 0) <= 0)) return null;

    // These offerings are deliberately outside iWorks' published service
    // scope; exclude by service name/category, never by incidental mentions
    // of bank accounts in unrelated service descriptions.
    $category = strtolower(trim((string)($service['category'] ?? '')));
    foreach (['banking', 'bank account', 'loan', 'wallet', 'payment gateway'] as $term) {
        if (str_contains($normalized, $term) || str_contains($category, $term)) return null;
    }

    // One canonical CAC product, with structure-specific quote at intake,
    // NOT the fixed historical Ltd service price.
    if ($slug === 'company-registration') {
        // The client catalogue consumes already decorated public offers.
        // Do not overwrite the actual Ltd price/name with Enterprise pricing.
        if (($service['_iworks_registration_type'] ?? '') === 'company') {
            $service['_iworks_checkout_mode'] = 'cac';
            return $service;
        }
        if (function_exists('cac_public_service_record')) {
            $service = cac_public_service_record($service);
            if ($service === null) return null;
        }
        $service['_iworks_checkout_mode'] = 'cac';
        return $service;
    }
    // A single Nigerian SCUML guidance service; no fabricated jurisdiction FX
    // product variant or Business Name/Ltd price split in the public catalogue.
    // SCUML uses the standard independent market price resolver.
    if ($slug === 'trademark') {
        $service['_iworks_checkout_mode'] = 'trademark';
        return $service;
    }

    // Website builds are priced by an accepted brief, not an unbounded
    // generic invoice. The package examples appear on the service page;
    // approved scope is invoiced only after a human review.
    if ($slug === 'website-design-development') {
        $service['_iworks_checkout_mode'] = 'consultation';
        $service['short_description'] = 'Choose a landing page, business website, online store or bespoke platform. Submit your project brief and receive a fixed written quotation before payment.';
        return $service;
    }

    // Incorporated trustees and Ltd by Guarantee need their own legal
    // intake/review; never mis-sell them as a standard self-serve Ltd.
    $specialist = in_array($slug, [
        'incorporated-trustees',
        'social-enterprise-ltd-by-guarantee',
    ], true) || str_contains($normalized, 'incorporated trustee')
        || str_contains($normalized, 'limited by guarantee')
        || str_contains($normalized, 'ltd by guarantee');
    $service['_iworks_checkout_mode'] = $specialist ? 'consultation' : 'standard';
    if (!$specialist && iworks_catalogue_market_currency() === 'USD') {
        require_once __DIR__ . '/launch_packages.php';
        $rate = iworks_international_standard_rate($slug);
        if ($rate !== null) {
            $service['price'] = $rate;
            $service['currency'] = 'USD';
        } else {
            // The overseas market cannot pay a Nigeria-only service price
            // converted at FX where no international offer exists.
            $service['_iworks_checkout_mode'] = 'consultation';
        }
    } elseif (!$specialist && strtoupper((string)($service['currency']??'NGN')) !== 'NGN') {
        // A legacy USD base is not a configured domestic tariff.
        $service['price']=0;
        $service['currency']='NGN';
        $service['_iworks_checkout_mode']='consultation';
    }
    return $service;
}


/**
 * Two separate customer-facing CAC offers, one underlying service/price editor.
 * The Enterprise slug is virtual: it does not create a duplicate DB service.
 * Company pricing remains based on the underlying Ltd record; Business Name
 * pricing comes from the dedicated admin CAC settings.
 */
function iworks_customer_registration_variants(array $service): array
{
    if ((string)($service['slug'] ?? '') !== 'company-registration') return [];
    $base = iworks_customer_published_service($service);
    if ($base === null) return [];

    $business = $base;
    $business['slug'] = 'cac-business-name';
    $business['name'] = 'Business Name (Enterprise)';
    $business['short_description'] =
        'For sole proprietors and partnerships. Register your trading name without forming a separate limited company.';
    $business['_iworks_registration_type'] = 'business';
    $business['description'] = '<p>Register an Enterprise or Business Name with CAC. Choose one proprietor or a partnership, then provide a proposed name, nature of business, registered address and valid identification.</p>';
    $business['featured_bullets'] = [
        'Sole proprietorship or partnership',
        'Preliminary proposed-name screening',
        'Traceable registered business address',
        'Owner identification and document checklist',
    ];

    $company = $base;
    $company['slug'] = 'company-registration';
    $company['name'] = 'Private Limited Company (Ltd)';
    $company['short_description'] =
        'For a registered company limited by shares, with one or more directors and shareholders.';
    $company['_iworks_registration_type'] = 'company';
    $company['description'] = '<p>Register a private Nigerian company limited by shares (Ltd). Provide its name, business activity, registered address, director/shareholder details and share capital. Specialist legal structures require a separate consultation.</p>';
    $company['featured_bullets'] = [
        'Private company limited by shares',
        'Directors and shareholders',
        'Share capital and ownership details',
        'Guided CAC filing documentation',
    ];
    $companyAmount = max(0, (float)($service['price'] ?? 0));
    if (function_exists('cac_company_quote')) {
        try { $companyAmount = cac_company_quote(1); }
        catch (Throwable $error) { $companyAmount = 0; }
    }
    $company['price'] = $companyAmount;
    $company['currency'] = 'NGN';
    if ($companyAmount <= 0) {
        // A missing price must never crash the public site or show a
        // misleading free-company offer.
        $company['_iworks_checkout_mode'] = 'consultation';
    }

    return [$business, $company];
}

/** Reusable, deduplicated published catalogue for both public and portal. */
function iworks_customer_published_catalogue(array $services): array
{
    $visible = [];
    foreach ($services as $service) {
        if (!is_array($service)) continue;
        $item = iworks_customer_published_service($service);
        if ($item === null) continue;
        $slug = (string)($item['slug'] ?? '');
        if ($slug === 'company-registration') {
            // Two distinct customer choices backed by one existing CAC
            // service ID. Do not clone or renumber historical DB records.
            foreach (iworks_customer_registration_variants($service) as $choice) {
                $choiceSlug = (string)$choice['slug'];
                $visible[$choiceSlug] = $choice;
            }
            continue;
        }
        if (!isset($visible[$slug])) $visible[$slug] = $item;
    }
    return array_values($visible);
}

/** True only for an ordinary product that may use the standard invoice flow. */
function iworks_customer_can_standard_checkout(array $service): bool
{
    $visible = iworks_customer_published_service($service);
    return $visible !== null && ($visible['_iworks_checkout_mode'] ?? '') === 'standard'
        && (float)($service['price'] ?? 0) > 0;
}


/**
 * Single product price presentation for the public directory, detail page and
 * authenticated customer catalogue. Never accepts user-submitted prices.
 *
 * The product policy has already applied CAC variants before calling this.
 * Actual invoices and filing quotations are still calculated by the
 * existing trusted checkout services at the time an order is placed.
 */
function iworks_customer_product_price(array $service): array
{
    $slug = strtolower(trim((string) ($service['slug'] ?? '')));
    $mode = strtolower(trim((string) ($service['_iworks_checkout_mode'] ?? 'standard')));
    $currency = strtoupper(trim((string) ($service['currency'] ?? default_currency())));
    if ($currency === '') {
        $currency = default_currency();
    }
    $amount = max(0.0, (float) ($service['price'] ?? 0));
    if ($amount>0 && in_array($slug, ['company-registration','cac-business-name'], true)
        && iworks_catalogue_market_currency() === 'USD') {
        // This display matches the default one-director / sole-proprietor
        // iWORKS-only guided quote; official filing fees remain separate.
        $marketPremium = max(1.0, min(4.0,(float)(function_exists('setting')
            ? setting('diaspora_cac_service_multiplier','1.6') : '1.6')));
        $rate = function_exists('fx_ngn_per_usd') ? max(1.0,fx_ngn_per_usd()) : 1600.0;
        try {
            $amount = function_exists('cac_market_start_price')
                ? cac_market_start_price($amount,($slug==='cac-business-name'||($service['name']??'')==='Business Registration')?'business':'company','USD')
                : round($amount * $marketPremium / $rate,2);
        } catch (Throwable $error) { $amount=0; }
        $currency = 'USD';
    }

    if ($slug === 'trademark' && function_exists('trademark_price_usd')) {
        try {
            $currency = iworks_catalogue_market_currency();
            $amount = trademark_market_unit_price($currency);
        } catch (Throwable $error) {
            // Do not invent a filing fee if current configuration fails.
            $amount = 0.0;
        }
    }

    // Standard checkout explicitly rejects zero-price catalogue products.
    // An unconfigured CAC/trademark price must also never look "free".
    $isEnquiry = $mode === 'consultation' || $amount <= 0.0;
    $display = $mode === 'consultation'
        ? 'Specialist quote'
        : ($isEnquiry
            ? 'Request a quote'
            : ($slug === 'trademark'
                ? $currency . ' ' . number_format($amount, 2) . ' per class'
                : money($amount, $currency)));

    $tax = max(0.0, (float) ($service['tax_percent'] ?? 0));
    if (in_array($slug, ['company-registration', 'cac-business-name'], true)) {
        // Use the same CAC filing policy as the eventual quote/invoice, not
        // an unrelated generic service tax percentage.
        $tax = function_exists('cac_filing_tax_percent')
            ? cac_filing_tax_percent()
            : 0.0;
    }
    $taxNote = !$isEnquiry && $tax > 0
        ? 'Tax rate: ' . number_format($tax, 2) . '%. Final total is shown before payment.'
        : '';

    return [
        'display' => $display,
        'label' => $isEnquiry ? 'Pricing' : 'Starting from',
        'amount' => $amount,
        'currency' => $currency,
        'is_enquiry' => $isEnquiry,
        'tax_note' => $taxNote,
        'checkout_mode' => $mode,
    ];
}
