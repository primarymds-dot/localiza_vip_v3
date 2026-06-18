<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$result = App\Support\EnsureMasterUser::run();
$check = App\Support\EnsureMasterUser::verify();

echo "Master ID: {$result->id}\n";
echo 'Hash bcrypt: '.(Illuminate\Support\Facades\Hash::isHashed((string) $result->password) ? 'sim' : 'nao')."\n";
echo 'Hash::check: '.($check['hash_check'] ? 'sim' : 'nao')."\n";
echo 'Auth::attempt: '.($check['auth_attempt'] ? 'sim' : 'nao')."\n";
echo 'Role Master: '.($check['has_role'] ? 'sim' : 'nao')."\n";
echo $check['message']."\n";

exit($check['ok'] ? 0 : 1);
