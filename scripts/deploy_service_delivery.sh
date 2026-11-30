#!/usr/bin/env bash
# Cumulative source-only update. No credentials, customer data or schema writes.
# Accepts the known releases since 8004081, including partly installed releases.
set -Eeuo pipefail

service_blob_hash() {
 local file="$1" size
 size="$(wc -c < "$file")"; size="${size//[[:space:]]/}"
 { printf 'blob %s\0' "$size"; cat "$file"; } | sha1sum | cut -d ' ' -f1
}

# Merge only exact-context changes into a private staging copy.
# A reverse dry run identifies changes already installed, without reverting them.
service_stage_from_base() {
 local live="$1" base="$2" target="$3" staged="$4" code=0
 diff -u --label source --label source "$base" "$target" > "$staged.diff" || code=$?
 [[ "$code" == 1 ]] || return 1
 cp "$live" "$staged"
 if patch --batch --forward --fuzz=0 "$staged" "$staged.diff" > "$staged.log" 2>&1; then return 0; fi
 if patch --dry-run --force --reverse --fuzz=0 "$live" "$staged.diff" > "$staged.log" 2>&1; then
  cp "$live" "$staged"; return 0
 fi
 rm -f "$staged" "$staged.rej" "$staged.orig"
 return 1
}

# Before using a later baseline for a custom file, prove its earlier updates
# are already present. Otherwise a small later patch could skip an older update.
service_contains_prior_changes() {
 local live="$1" oldest="$2" candidate="$3" scratch="$4" code=0
 if cmp -s "$oldest" "$candidate"; then return 0; fi
 diff -u --label source --label source "$oldest" "$candidate" > "$scratch" || code=$?
 [[ "$code" == 1 ]] || return 1
 patch --dry-run --force --reverse --fuzz=0 "$live" "$scratch" > "$scratch.log" 2>&1
}

service_release_manifest() {
 cat <<'MANIFEST'
app/auth.php|0|9ce72ced428daac7640a637ed1b93738e373fd56|8165a0d42e30510f6a0ea3e6351fbe5073a4437a@aa1e524d1d5d287be5f5009c6307938ed2348014
app/auth_rate_limits.php|0|380cd8d070f7b19be4cf07d4d5425db069c11f66|dab85b39b888f65a5bf7838004942f16aa18590f@8ca5743af403fa5c25503aa19349d99027ae1160
app/bootstrap.php|0|3cc8d5187e523b20b756ba88daed62c6242b40e9|9fcee2264efaadb90947a0523d6ded6f961381c5@8004081285c6f028b417fbd347b448ed75901401
app/business_launch.php|1|250760f8c67ad8ea7c6206336081cbaa4c107f02|118166437b1035c4f9e0073c900c768c25d8c85c@b86ed8f816d0518bcc7606af0f2d09f811d82310
app/cac_filing.php|0|f9f5b6bba0a4d918c13b01bfd5558839c0acd922|72ca9c9475c43d595528c4dfe5d9613da02ef644@aa1e524d1d5d287be5f5009c6307938ed2348014
app/cac_progress.php|0|c231a770f8fdeaec876507d8e2d98ce06fb6d78b|ac1eb47bbd4dea526eb7981786d83871aee2b2f3@dc835f5e0db8b3bc0cd996a78155e9b0e82414e6 2f63f9dbc075a0ea26ed66c69c7129ebb9b7a9f4@8ca5743af403fa5c25503aa19349d99027ae1160
app/customer_service_policy.php|0|5a7635b400bc049c953300f461ce4093b431d782|4586e35f2e5656da53dbed667d5159d188153e51@aa1e524d1d5d287be5f5009c6307938ed2348014 7775cec9bf1b2de11a239095a72710d1e015e0ca@8004081285c6f028b417fbd347b448ed75901401
app/domain.php|0|8581f5b952afe2aa187326da6ce743638bf60f67|888becfd09e7e952b36f45a0eb4b55994c56a41a@697cda8660428e6bf4ea6fb56c7891facb4f7d63 5468a7989abe5d7cc7a07b0d503bba9bfba271bd@79c7cafacee8f450215dd8b855db4005555fd336 a73a9c607ac5c64b88c6db4dba0d0a67fcf215a0@dc835f5e0db8b3bc0cd996a78155e9b0e82414e6 6584d967cc2dea98cfed8fb879c847567c48071d@8ca5743af403fa5c25503aa19349d99027ae1160 49a796ecf848f4233cb58d2cd125bddf1abe6a9d@4a1f47114a69f48cdc170c59b9f66d67670537bb 2b7d3007ea51586a097162840be1f8e4919b3384@aa1e524d1d5d287be5f5009c6307938ed2348014 6944b30f975b10731dce6daccd6ffbb0f06f1d29@8004081285c6f028b417fbd347b448ed75901401
app/file_access.php|0|446ec1a485d3c4a330ea41046cff3827b232f815|9a527ba8d233e453032d78700763ccb4167947c1@4a1f47114a69f48cdc170c59b9f66d67670537bb
app/job_reviews.php|0|09161a5b1300fd654ac45f6c8ead7ebb5d54d657|1af6e52b325b8d373ebc98a5ceb61a51023da409@697cda8660428e6bf4ea6fb56c7891facb4f7d63 2e952e9b2908d81f6867023753d186dd2714b783@7e4b3e00d08ce5d12b224108bfbeee06cd431333 f98697ccab5ecf73acdda42cd265fe3c5bfa775f@4a1f47114a69f48cdc170c59b9f66d67670537bb
app/launch_packages.php|0|637d64b1588a223ce9f8595d4db48999c5b4ae53|2bdf716446b9138050ee182084faf7a5b6590a08@8004081285c6f028b417fbd347b448ed75901401
app/order_intent.php|0|a003e19ae71eecbac92ceedcd646f85d2d2dbb11|327e391d2ff2d2483ae56cf9cf7496b7c3768120@4a1f47114a69f48cdc170c59b9f66d67670537bb
app/public_seo.php|0|66bfe04d353ebf962720c7dc43e8c0fe9470136f|67d9260b2defb23294de1d87a2a68cd1fddb09b8@b86ed8f816d0518bcc7606af0f2d09f811d82310
app/service_delivery.php|1|947ed8ea0585788467d550ab984fe6f1ee90ebc2|baa1f509052dc2a5a577829d5535cbfba745d760@8ca5743af403fa5c25503aa19349d99027ae1160 f5ad38352c54d17c23b408856338389d877c3a80@0c2c22dbc668665be968eb59f845d0e6115fa603 1e8c9841866df70b22ac75971f32512eda503e6a@1895770d0a9c6a58b7623981a575db67c0198782
app/trademark_applications.php|0|d4840f959868d71f831c71f50d0639dece53bf56|5a5f22a1e280e5a32daa93372b7b2ae2a643500e@aa1e524d1d5d287be5f5009c6307938ed2348014
assets/css/cac-registration.css|0|d89ee04367ebab0ab008e9c39e04a6bf1e3d5755|9eb137cd07029c7ee8f29efa2e34a7df2b154f55@aa1e524d1d5d287be5f5009c6307938ed2348014 1ac2b830d018e645457f529c98c3aec60bda9c04@8004081285c6f028b417fbd347b448ed75901401
assets/css/insights-admin.css|1|c109bea3327bdc0fa56348417daa16e917290ea2|
assets/css/media-admin.css|1|33da35bf50988f63db5e0d0b853a22986204a0c9|
assets/css/payment-review-mobile.css|0|ff432e31898b9afa917b1da9e04361ce806fb733|d6511445dbefb6cc983cd833bc87ae31e8f06760@8ca5743af403fa5c25503aa19349d99027ae1160
assets/css/service-admin.css|1|884fbada5390414f3617f4ab7fa0ea0c926d55da|
assets/css/tracking-form.css|1|2d2c9bf4e2bb45dbf27bb7523e12ba1fedd54bd1|
index.php|0|a85dbcefe05f3fc9545cd5b344475d573939f8dc|ee96d0fe016aed6788a746208138e47e959a592f@b86ed8f816d0518bcc7606af0f2d09f811d82310 d0975440b4f3507b252189d533ac62cad7f9b58e@549cd90745ec2dd504ffc128247df04ec4e2f3c9 a359e4eac579faff7959eb2f39742ffec62448d2@79c7cafacee8f450215dd8b855db4005555fd336 072e9409507027f8f9bd208640a7b4b281799ef4@1c9e448992ce01dad32a1cb1ee19ca39b5f74f1b 2447ec14591582d290e1726c457c84a4226355d1@8ca5743af403fa5c25503aa19349d99027ae1160 64c341199739c8aaaaab654b54fb26095ecbfd96@4a1f47114a69f48cdc170c59b9f66d67670537bb 9e9be1913869735c892d0f8e141e8fc592ed75be@aa1e524d1d5d287be5f5009c6307938ed2348014 8f803d48dd92c7ebdab5f23c6605c65d9c7ff9fb@8004081285c6f028b417fbd347b448ed75901401
preview.php|0|deaa0550b13c96a6a594da8e62ea55ab2e057096|2a2d669a9cbb657a3840b3b8229161b0b84159e4@4a1f47114a69f48cdc170c59b9f66d67670537bb
views/agents.php|0|94c19ae8e7f2eaa0b3198a5b2537d3c368e74b63|17cfd9314a7752a982e34371ff12bbb2cdda504b@d0a99e4a697e0faf377e339606eb750b13466439 94163e92a308ee78e6be3f57f149251f4be7adcd@aa1e524d1d5d287be5f5009c6307938ed2348014
views/blog.php|0|bb3f14d1eda492ca1d4b8eababdf7452acc7f1ee|569f25b518c84182c9d191e861874540a1fa16a3@aae504e4a3a1608e88d592f7f26f2155b9b84043 b9bb31deffe7882b83ba7d6cc1571ef1d5c1557c@79c7cafacee8f450215dd8b855db4005555fd336
views/client-cac-filing.php|0|0ec0e9f0f8b4afe06ecafaae3648936acbf2c62d|cfd2a72e1b465759a6ce0fbd41f9301f5f88e35d@aa1e524d1d5d287be5f5009c6307938ed2348014
views/client-dashboard.php|0|f054596aba3c343a84926119bb16e118d0a69308|1f22211274973cbcfbc5900145afadd5395fc722@549cd90745ec2dd504ffc128247df04ec4e2f3c9
views/client-job.php|0|9291447c507cb72ed857f27f76663ca13f6a8070|ee8b8c844f8c620b17d2d7aa7075b860fa367597@4a1f47114a69f48cdc170c59b9f66d67670537bb bc093b58381984eefb2cd3d7e9f939a804d54128@8004081285c6f028b417fbd347b448ed75901401
views/client-service-checkout.php|0|37f401b33c78d67ff95cf8b0c3972f1e990526cb|48fad85ffd29754c3f8760d9de4020ec48ef0ced@8004081285c6f028b417fbd347b448ed75901401
views/client-trademark.php|0|01631511e87bbce766e7484f4db5adc67ace5384|b5645044e66fa32d7beaebc742a1e76b868e22ee@aa1e524d1d5d287be5f5009c6307938ed2348014
views/community.php|0|25a3b85ae1f6ce6d9ea43f7cde3a4c7d174e3d7f|7d1b579027573b577808c53ffc82e44472f2254d@d0a99e4a697e0faf377e339606eb750b13466439
views/dashboard.php|0|228aa048f30a4ac911e660c159d2b815eb98f20f|761dfbb900f8bffbd16ea0e9585a62ef659eb3a8@aa1e524d1d5d287be5f5009c6307938ed2348014 a6511899098d21e6d6fc971fcf47f727d041c87d@0c2c22dbc668665be968eb59f845d0e6115fa603
views/exports.php|0|1d629774ddb4b1cf19da7563e09b7adc4d548f39|e34feea38a8a2f86db232a043a35875afbf79d31@d0a99e4a697e0faf377e339606eb750b13466439
views/job.php|0|c42f6aeee9e6f03b8f97b57584730669c16833d0|9ce3674e19e73fe41da8f09308e90e6a8273402e@fc0a48feaf52e9500eaf69993ef06a214ae822d1 6417fb02e7ab1b885ea9a7231729c9d32cc8cfdf@697cda8660428e6bf4ea6fb56c7891facb4f7d63 638dfc7a660a0475dafb5ddde66e2d0cb5d0be05@8ca5743af403fa5c25503aa19349d99027ae1160 565faf00d710da8d512a507aa7a4f6ccc49c7812@4a1f47114a69f48cdc170c59b9f66d67670537bb ccae1a4435a8e88fd10593ea7ea06650e2890b59@aa1e524d1d5d287be5f5009c6307938ed2348014 9085309293ac22dd84355b4c907e910e0fcc48fd@0c2c22dbc668665be968eb59f845d0e6115fa603 37612707ae4d946d4641838c83a93a72d649cd66@8004081285c6f028b417fbd347b448ed75901401
views/jobs.php|0|2fb585880d6e8ae1fcacffc230470beb66080c1a|c7abd40809d8fc58239c48d53aa3b01825fd7081@aa1e524d1d5d287be5f5009c6307938ed2348014 2cb0073e3f51ee5b909266566bf954e0b903dffd@8004081285c6f028b417fbd347b448ed75901401
views/media-library.php|0|13cc8940d853b49835b37c276d61c8f03037603f|57c80ecc5a921005583a4dad4f1e10c265babe5e@1c9e448992ce01dad32a1cb1ee19ca39b5f74f1b
views/messages.php|0|6beaac5ee722c0b0554d0c018cead050e7ead254|dad758047df396d62cf1bb4f68d83ff0e1f8d6fb@d0a99e4a697e0faf377e339606eb750b13466439 6c331b9fdf59d5981d9c8a740365ede77902c3ab@aa1e524d1d5d287be5f5009c6307938ed2348014
views/partials/admin-media-picker.php|0|1b4eaf417ee7c631c29b0acb82977fe25d60cc3a|2994cc65ae5bb2d951bc0c86592136654f69df8e@1c9e448992ce01dad32a1cb1ee19ca39b5f74f1b
views/partials/cac-progress.php|0|1b543fa657285cc3b170da2c751c515e495d2b14|1e35b4d2dcbd4fa67cd8a873915080afde386eb1@697cda8660428e6bf4ea6fb56c7891facb4f7d63 1e61887175490c8ba2e579ef3d0809b3ae811606@8ca5743af403fa5c25503aa19349d99027ae1160 ecce75a0220dce41e3d319b0435c2bd2a696d926@4a1f47114a69f48cdc170c59b9f66d67670537bb fc7d11522000517be5fd396875885df5de504fca@aa1e524d1d5d287be5f5009c6307938ed2348014
views/partials/client-header.php|0|887444393a146c2d56f62ef07d268e3aab0b4894|c5c584ab3ccadb64296fead67bd10de8aeb556e7@fc0a48feaf52e9500eaf69993ef06a214ae822d1 16a19c440ec27d6dc6bd2c25ff5c13d40393f568@aa1e524d1d5d287be5f5009c6307938ed2348014 1073f0155f54fc153056255f260fbec104622946@8004081285c6f028b417fbd347b448ed75901401
views/partials/footer.php|0|4ec471c889e07166b7cca485329e0df4ce447256|6a5c36fbb336abda4dc6d7cd2d107635d30e245b@fc0a48feaf52e9500eaf69993ef06a214ae822d1 66b0b5dab3b412b75f57c63cdad4c23290f8bba3@7e4b3e00d08ce5d12b224108bfbeee06cd431333 f3711265368f6fcb2e551cf814380787379079c1@4a1f47114a69f48cdc170c59b9f66d67670537bb
views/partials/header.php|0|02f9c2b167660e419a5ce47df1960c14a2cb86b4|4a7c2855f369fab5e7cc6ae21299a4509932cfa3@fc0a48feaf52e9500eaf69993ef06a214ae822d1 df89a71219785045e6345b60595ef13681140181@79c7cafacee8f450215dd8b855db4005555fd336 06a68d773ef5641e2ea036b77adf06a356b435d6@1c9e448992ce01dad32a1cb1ee19ca39b5f74f1b f5a8dc0d01450fa9d11ef449750c30f25b74dc09@c5ee44fbea4b6539a88af14861aec14d42d549fb 55eaf77ff666f2ef9868aba645dbf3047fb87633@aa1e524d1d5d287be5f5009c6307938ed2348014 f61b09aa897caeaabf9d21e1d5b0258e24d68b02@8004081285c6f028b417fbd347b448ed75901401
views/partials/public-header.php|0|7484154d284bf38203773b2e1ed3ee8a59d7d49e|7aeab0252dbf3b6daea26ed7606cd9a87683d2cf@b86ed8f816d0518bcc7606af0f2d09f811d82310 0e3eedf9edfe1c202b6542443dd1f9464ebcf7ec@27645dda7b5e118876065ce5522dd94db5171d2b 3a8e234b68ce641e22cf722341e0e41e3ff01cae@79c7cafacee8f450215dd8b855db4005555fd336
views/partials/public-review-carousel.php|0|a6d1dd3740d6a6a8288a3da5d25345955f149017|76d42c37427233f6ec946aff4a61c45741711fe0@4a1f47114a69f48cdc170c59b9f66d67670537bb
views/partials/service-progress.php|1|1f1c0b43152bcc7700d0ac39b76ca7ab83b34268|dceed49ee848dc41fcaacd65d2732b6882c68066@697cda8660428e6bf4ea6fb56c7891facb4f7d63 eda3f4a1518a41150e685db3e790cc1b3090629d@8ca5743af403fa5c25503aa19349d99027ae1160 738478dd2c21939f7ac10dd10d95b98689571551@aa1e524d1d5d287be5f5009c6307938ed2348014
views/payments.php|0|65bcadb5095fb6dc885884c9ffe0ef053b09687e|4d7f86e5a02aec212ac98f64a6e6fac691b6e61d@dc835f5e0db8b3bc0cd996a78155e9b0e82414e6 24c09cb32e16f090644c1a6fadfbf304adec3c17@8ca5743af403fa5c25503aa19349d99027ae1160
views/payouts.php|0|f3817bba339385d2ccc49c43cf3286686c09761a|31fa7b886dd698170e09d9fc4ec3b02a9b4a6dad@d0a99e4a697e0faf377e339606eb750b13466439
views/public-business-launch.php|1|81d6affc3938b17a52b96e2eb1e70b8302d53558|46113caa07ab99a961701066c99a7adb1410041f@28e61889b6174bdca7bcb7b81fa78dc5112f2f19 2c798a48fdbfb4cb0db48403fb6ac2c9be6e50fc@b86ed8f816d0518bcc7606af0f2d09f811d82310
views/public-home-clean.php|0|36c1881decda7e44ad09e056c003935615dd7a2a|badbb205c2d39092a49bf4785c82654b253d925e@b86ed8f816d0518bcc7606af0f2d09f811d82310 c911956eb86c24fe9c9c81e411b33edd2e609665@549cd90745ec2dd504ffc128247df04ec4e2f3c9 1e6a9199dc4c43fafaf410285e70de483844e8e5@79c7cafacee8f450215dd8b855db4005555fd336 37ddf146a28e6f1f5b5ba5ebcf15ebf33e2ca591@8ca5743af403fa5c25503aa19349d99027ae1160
views/public-page.php|0|d1d5fb679e11a956317cb39f7c8a37bb2b17a849|f575af4bc25166beded3ada7a0a7bcc0b789ec4c@8ca5743af403fa5c25503aa19349d99027ae1160
views/public-service-detail.php|0|ddbad8c7e3feb119cf1dd0ba4bfaadfbbc221e4a|753214d4459fb7f026572142f954c124958e9d82@0c2c22dbc668665be968eb59f845d0e6115fa603
views/public-services-refined.php|0|752482a5056ab8f14bd6aa9a8990629f3abd7d41|f7242ff024f9cd9974c2f71a66e19dcca731d1f1@549cd90745ec2dd504ffc128247df04ec4e2f3c9
views/public-track-clean.php|0|715b0214c23b7af81994e57f9d6046d8e58c6a01|185364c5437d94d59d3e549f974ae51e9c75011e@79c7cafacee8f450215dd8b855db4005555fd336 0c213bdc0647ed16dddaadeca3138be54a22bc30@8ca5743af403fa5c25503aa19349d99027ae1160
views/services.php|0|ac37bff54b4328f83f32c9633c9ab2f94db52c34|a290e1ed126a4324b8f08c5bddfefe8dc1929fa2@549cd90745ec2dd504ffc128247df04ec4e2f3c9 93358b0b39f38495b6d770bc59881bac6f4d4fea@92d972ea95ad5d6427d32f7d1b367831e7f69b64 f129baee53477b42aefa90cbcdabc825baa96894@1c9e448992ce01dad32a1cb1ee19ca39b5f74f1b 2239422ffd1e397ad2fd28b3721a3e1c39a4935c@b6eee86117b3fd4dd63fe91704f5cd0784497290 212dc3bb94ba437ec049aac2b368ed7c576c6e70@c5ee44fbea4b6539a88af14861aec14d42d549fb aa424adf342d6a096587f5976a30fa299611ad17@aa1e524d1d5d287be5f5009c6307938ed2348014 abb5562c43ce4368cbe7690975f0958d1fe0b13a@8004081285c6f028b417fbd347b448ed75901401
views/settings.php|0|e99a6f7eeeee4fbde1851f4a1d00adef29a016ad|e214bafc1f2dec7b94780947523f7dd76f9aa6f7@aa1e524d1d5d287be5f5009c6307938ed2348014
views/staff-cac-review.php|0|c1da7e6173c1726ab67739177aa239b6a15209a6|3c48582be4a23bc16ad3c5963653290fbcdc0204@4a1f47114a69f48cdc170c59b9f66d67670537bb
views/users.php|0|0f976dd8ebe0ba81b678a2c246410d4541381fb5|f497eec4e3d574dbfc8c3f272b9d814cba1a0715@aa1e524d1d5d287be5f5009c6307938ed2348014 72f36e027c8cbc1e7677d3d1fd5b16ea87d13680@0c2c22dbc668665be968eb59f845d0e6115fa603
views/withdrawals.php|0|2a0faeec06ed4cb2d027a43fb0998dc148b09638|83691dbbd53ea23ee7a20a79e72669b94774230d@d0a99e4a697e0faf377e339606eb750b13466439
views/otp.php|0|1de4bb1fe456f644bcc5cb5222485ec2e53ca34e|d9c73bb2a4e4152066d85b7590dd1ceac44b3c31@fc0a48feaf52e9500eaf69993ef06a214ae822d1
assets/css/portal-mobile-workspace.css|1|32c6388e80b09c18a46bac309d16981fe57bb555|
views/partials/portal-account-menu.php|1|6dcae8c1609bdd76d45e9b61e10334986208f072|
MANIFEST
}

service_release_finish() {
 local rc=$?
 trap - EXIT
 if [[ "${STARTED:-0}" == 1 ]]; then
  echo 'Restoring source from the private backup.'
  [[ ! -s "$WORK/existing" ]] || tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "WARNING restore manually: $BACKUP"
  while IFS= read -r f; do rm -f "$ROOT/$f"; done < "$WORK/added"
 fi
 [[ -z "${WORK:-}" ]] || rm -rf "$WORK"
 [[ -z "${LOCK:-}" ]] || rmdir "$LOCK" || true
 exit "$rc"
}

service_release_main() {
 umask 077
 SHA="${1:-}"
 [[ "$SHA" =~ ^[a-f0-9]{40}$ ]] || { echo 'BLOCK immutable SHA required'; return 3; }
 REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
 PUBLIC="$(readlink -f "$HOME/public_html")"
 ROOT="$(readlink -f "$PUBLIC/portal.iworksgt.com")"
 [[ "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" && -f "$ROOT/index.php" ]] || { echo 'BLOCK portal path not found'; return 3; }
 grep -Fq 'portal.iworksgt.com/index.php' "$PUBLIC/index.php" || { echo 'BLOCK unexpected apex controller; no files changed'; return 3; }
 for cmd in curl diff patch tar mktemp cmp sha1sum wc cut; do command -v "$cmd" >/dev/null; done
 OPS="$HOME/iworks-release-operations"; mkdir -p "$OPS"; chmod 0700 "$OPS"
 LOCK="$OPS/.academy-release-lock"
 mkdir "$LOCK" || { echo 'BLOCK another release running'; return 3; }
 WORK=''; BACKUP=''; STARTED=0
 trap service_release_finish EXIT
 WORK="$(mktemp -d "$OPS/service-delivery-stage-XXXXXXXX")"
 PHP=''
 # Prefer native PHP binaries over the cPanel CLI wrapper that can emit cache warnings.
 for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php "$(command -v php || true)"; do
  if [[ -x "$candidate" ]] && "$candidate" -r 'exit(PHP_VERSION_ID>=80200&&extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);' > "$WORK/php-check.log" 2>&1; then PHP="$candidate"; break; fi
 done
 [[ -n "$PHP" ]] || { echo 'BLOCK PHP 8.2+ with pdo_mysql and mbstring required'; return 3; }
 echo '=== iWorks current service workspace ==='
 echo "Release: $SHA"
 curl -fsSL --retry 2 --max-time 60 "https://api.github.com/repos/oprahayo/iworksgt-service-portal/actions/runs?head_sha=$SHA&per_page=30" -o "$WORK/ci.json"
 "$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);foreach($j["workflow_runs"]??[] as $r){if(($r["name"]??"")==="CI"&&($r["head_sha"]??"")===$argv[2]&&($r["event"]??"")==="push"){if(($r["conclusion"]??"")==="success")exit(0);break;}}fwrite(STDERR,"BLOCK CI has not passed for ".$argv[2]."; no files changed\n");exit(3);' "$WORK/ci.json" "$SHA"
 echo 'PASS pinned CI'
 "$PHP" -r 'require $argv[1];db_one("SELECT id,client_id,kind,status,job_id,data_json,docs_json FROM cac_filing_applications LIMIT 1");db_one("SELECT id,job_id,mime_type FROM job_files LIMIT 1");db_one("SELECT id,target_url FROM notifications LIMIT 1");db_one("SELECT scope,subject_hash,window_started_at,attempts FROM auth_attempt_limits LIMIT 1");$column=db_one("SELECT CHARACTER_MAXIMUM_LENGTH AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=0x6a6f6273 AND COLUMN_NAME=0x6a6f625f636f6465");if((int)($column["n"]??0)<28)throw new RuntimeException("Job code storage too short; controlled migration required");echo "PASS existing service and tracking schema\n";' "$ROOT/app/bootstrap.php"
 : > "$WORK/changes"; : > "$WORK/existing"; : > "$WORK/added"; : > "$WORK/live-hashes"
 while IFS='|' read -r f new expected versions; do
  [[ -n "$f" ]] || continue
  parent="$(readlink -f "$(dirname "$ROOT/$f")")"
  [[ ! -L "$ROOT/$f" && -d "$parent" && ( "$parent" == "$ROOT" || "$parent" == "$ROOT/"* ) ]] || { echo "BLOCK unexpected source path: $f"; return 3; }
  mkdir -p "$WORK/target/$(dirname "$f")" "$WORK/stage/$(dirname "$f")"
  target="$WORK/target/$f"; staged="$WORK/stage/$f"
  curl -fsSL --retry 2 --max-time 60 "$REPO/$SHA/$f" -o "$target"
  [[ "$(service_blob_hash "$target")" == "$expected" ]] || { echo "BLOCK source manifest mismatch: $f"; return 3; }
  if [[ -f "$ROOT/$f" ]] && cmp -s "$ROOT/$f" "$target"; then continue; fi
  live_hash='missing'; matched=0
  if [[ ! -e "$ROOT/$f" ]]; then
   [[ "$new" == 1 ]] || { echo "BLOCK missing existing source: $f"; return 3; }
   cp "$target" "$staged"; echo "$f" >> "$WORK/added"
  else
   [[ -f "$ROOT/$f" ]] || { echo "BLOCK source is not a regular file: $f"; return 3; }
   live_hash="$(service_blob_hash "$ROOT/$f")"
   for version in $versions; do
    if [[ "$live_hash" == "${version%@*}" ]]; then cp "$target" "$staged"; matched=1; break; fi
   done
   if [[ "$matched" == 0 ]]; then
    history=(); read -r -a history <<< "$versions"
    for ((version_index=${#history[@]}-1;version_index>=0;version_index--)); do
     version="${history[$version_index]}"
     curl -fsSL --retry 2 --max-time 60 "$REPO/${version#*@}/$f" -o "$WORK/base"
     [[ "$(service_blob_hash "$WORK/base")" == "${version%@*}" ]] || { echo "BLOCK baseline mismatch: $f"; return 3; }
     if [[ "$version_index" == "$((${#history[@]}-1))" ]]; then cp "$WORK/base" "$WORK/oldest"; fi
     service_contains_prior_changes "$ROOT/$f" "$WORK/oldest" "$WORK/base" "$WORK/prior.diff" || continue
     if service_stage_from_base "$ROOT/$f" "$WORK/base" "$target" "$staged"; then matched=1; break; fi
    done
   fi
   [[ "$matched" == 1 ]] || { echo "BLOCK overlapping custom changes: $f; no files changed"; return 3; }
   if cmp -s "$ROOT/$f" "$staged"; then continue; fi
   echo "$f" >> "$WORK/existing"
  fi
  case "$f" in *.php) "$PHP" -l "$staged";; esac
  echo "$f" >> "$WORK/changes"
  printf '%s|%s\n' "$f" "$live_hash" >> "$WORK/live-hashes"
 done < <(service_release_manifest)
 # Detect edits made while downloads were being staged, before writing anything.
 while IFS='|' read -r f live_hash; do
  if [[ "$live_hash" == missing ]]; then [[ ! -e "$ROOT/$f" ]] || { echo "BLOCK source changed during staging: $f"; return 3; }
  else [[ -f "$ROOT/$f" && "$(service_blob_hash "$ROOT/$f")" == "$live_hash" ]] || { echo "BLOCK source changed during staging: $f"; return 3; }; fi
 done < "$WORK/live-hashes"
 BACKUP="$(mktemp -d "$OPS/service-delivery-backup-XXXXXXXX")"
 if [[ -s "$WORK/existing" ]]; then tar -czf "$BACKUP/source.tgz" -C "$ROOT" -T "$WORK/existing"; tar -tzf "$BACKUP/source.tgz" >/dev/null; fi
 cp "$WORK/added" "$BACKUP/added.txt"; cp "$WORK/changes" "$BACKUP/changed.txt"
 printf '%s\n' "$SHA" > "$BACKUP/release.txt"
 STARTED=1
 while IFS= read -r f; do
  temporary="$(mktemp "$(dirname "$ROOT/$f")/.service-delivery-XXXXXXXX")"
  cat "$WORK/stage/$f" > "$temporary"
  if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temporary"; else chmod 0644 "$temporary"; fi
  mv -f "$temporary" "$ROOT/$f"; cmp -s "$ROOT/$f" "$WORK/stage/$f"
 done < "$WORK/changes"
 for page in blog services media cac_filing job notifications intake_submission; do
  status="$(curl -sS --max-time 30 -o "$WORK/response" -w '%{http_code}' "https://portal.iworksgt.com/index.php?page=$page&id=1")"
  case "$status" in 301|302|303|307|308|401|403) ;; *) echo "BLOCK guest route $page returned $status"; return 3;; esac
 done
 status="$(curl -sS -L --max-time 35 -o "$WORK/home.html" -w '%{http_code}' 'https://iworksgt.com/')"
 [[ "$status" == 200 ]] && grep -Fq 'iWorks Business Launch' "$WORK/home.html" || { echo 'BLOCK updated homepage did not render'; return 3; }
 status="$(curl -sS -L --max-time 35 -o "$WORK/launch.html" -w '%{http_code}' 'https://iworksgt.com/services/business-launch')"
 [[ "$status" == 200 ]] && grep -Fq 'business_launch_request' "$WORK/launch.html" && grep -Fq 'Global Business Launch' "$WORK/launch.html" || { echo 'BLOCK Business Launch did not render'; return 3; }
 STARTED=0
 echo "PASS current service workspace installed. Private backup: $BACKUP"
 echo 'Customer records and issued invoices preserved. Configure missing NGN/USD fees under Services.'
}

if [[ "${BASH_SOURCE[0]}" == "$0" ]]; then service_release_main "$@"; fi
