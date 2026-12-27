<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=array');
putenv('MAIL_MAILER=array');
putenv('APP_KEY=base64:'.base64_encode(random_bytes(32)));
chdir(dirname(__DIR__, 2));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
DB::purge('sqlite');
Artisan::call('migrate', ['--force' => true]);
$schema = Schema::class;
$relation = Relation::class;
$tables = $schema::getTables();
$fks = [];
foreach ($tables as $t) {
    foreach ($schema::getForeignKeys($t['name']) as $fk) {
        $fks[] = [$t['name'], implode(', ', $fk['columns']), $fk['foreign_table'].'.'.implode(', ', $fk['foreign_columns']), strtolower($fk['on_delete'])];
    }
}
echo '## Database foreign keys ('.count($fks).")\n\n| Child | Column | Parent | Delete |\n|---|---|---|---|\n";
foreach ($fks as $r) {
    echo '| '.implode(' | ', $r)." |\n";
}
$rels = [];
foreach (glob('app/Models/*.php') as $file) {
    $class = 'App\\Models\\'.basename($file, '.php');
    $ref = new ReflectionClass($class);
    foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
        $type = $m->getReturnType();
        if ($m->getDeclaringClass()->getName() !== $class || ! ($type instanceof ReflectionNamedType) || ! is_a($type->getName(), $relation, true)) {
            continue;
        }
        $model = new $class;
        $r = $model->{$m->getName()}();
        $kind = (new ReflectionClass($type->getName()))->getShortName();
        $target = $kind === 'MorphTo' ? 'polymorphic' : (new ReflectionClass($r->getRelated()))->getShortName();
        $rels[] = [basename($file, '.php'), $m->getName(), $kind, $target];
    }
}
echo "\n## Eloquent relations (".count($rels).")\n\n| Model | Method | Type | Target |\n|---|---|---|---|\n";
foreach ($rels as $r) {
    echo '| '.implode(' | ', $r)." |\n";
}
$routes = Route::getRoutes();
$rr = [];
foreach ($routes as $r) {
    $ms = implode('|', array_diff($r->methods(), ['HEAD']));
    $mw = array_map(fn ($m) => str_replace('App\\Http\\Middleware\\', '', $m), array_values(array_diff($r->gatherMiddleware(), $r->excludedMiddleware())));
    $rr[] = [$ms, $r->uri(), $r->getName() ?? '—', implode(', ', $mw) ?: '—'];
}
usort($rr, fn ($a, $b) => strcmp($a[1].$a[0], $b[1].$b[0]));
echo "\n## Registered routes (".count($rr)." entries)\n\nThe web group also includes EnsureAccountActive globally. Framework middleware inside web is not expanded here.\n\n| Method | URI | Name | Route middleware |\n|---|---|---|---|\n";
foreach ($rr as $r) {
    echo '| '.implode(' | ', array_map(fn ($s) => str_replace('|', ' / ', $s), $r))." |\n";
}
