<?php
// Smoke test: render batch-routing page and check modal markup placement.
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

config(['session.driver' => 'array']);
$app->instance('request', Illuminate\Http\Request::create('/', 'GET'));
auth()->login(App\Models\User::whereHas('roles', function ($q) {
    $q->where('name', 'Super Admin');
})->first() ?? App\Models\User::first());

$response = $kernel->handle(Illuminate\Http\Request::create('/production/batch-routing', 'GET'));
$html = $response->getContent();
echo "status=" . $response->getStatusCode() . "\n";

$posForm = strpos($html, 'id="transitionForm"');
$posFormEnd = strpos($html, '</form>', $posForm);
$posStages = strpos($html, 'id="stagesModal"');
$posContainers = strpos($html, 'id="containersModal"');
echo "transitionForm at $posForm, its </form> at $posFormEnd\n";
echo "stagesModal at $posStages, containersModal at $posContainers\n";
echo "stagesModal outside move form: " . ($posStages > $posFormEnd ? 'YES' : 'NO') . "\n";
echo "no script junk: " . (strpos($html, 'OLD];') === false && strpos($html, 'replacements[]') === false ? 'YES' : 'NO') . "\n";
echo "has stage form: " . (strpos($html, 'id="stageCrudForm"') !== false ? 'YES' : 'NO') . "\n";
echo "has stages table body: " . (strpos($html, 'id="stagesTableBody"') !== false ? 'YES' : 'NO') . "\n";

// div balance of the modal area
$start = strpos($html, 'id="stagesModal"');
$end = strpos($html, 'id="containersModal"');
$chunk = substr($html, $start, $end - $start);
echo "stages chunk open divs=" . substr_count($chunk, '<div') . " close=" . substr_count($chunk, '</div>') . "\n";
