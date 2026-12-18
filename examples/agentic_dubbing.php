<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Camb\Ai\CambAIClient;
use Camb\Ai\Model\EndToEndDubbingRequestPayload;
use Camb\Ai\Model\Languages;
use Camb\Ai\Model\TaskStatus;

$apiKey = $argv[1] ?? getenv('CAMBAI_API_KEY');
if (!$apiKey) {
    echo "Usage: php agentic_dubbing.php <API_KEY>\n";
    exit(1);
}

$client = new CambAIClient($apiKey);

$payload = new EndToEndDubbingRequestPayload();
$payload->setVideoUrl("https://github.com/Camb-ai/cambai-python-sdk/raw/main/tests/data/test_video.mp4");
$payload->setSourceLanguage(Languages::EN_US);
$payload->setTargetLanguages([Languages::FR_FR]);
$payload->setMode(EndToEndDubbingRequestPayload::MODE_AGENTIC);
$payload->setPrompt("Keep the tone formal. Preserve names.");

try {
    echo "Starting agentic dubbing task...\n";
    $result = $client->dub->endToEndDubbingDubPost($payload);
    $taskId = $result->getTaskId();
    echo "Task ID: " . $taskId . "\n";

    // Agentic dubs can take minutes. Keep the full agent_ task ID when polling.
    while (true) {
        sleep(5);
        $statusResult = $client->dub->getEndToEndDubbingStatusDubTaskIdGet($taskId);
        $status = $statusResult->getStatus();
        echo "Status: " . $status . "\n";

        if ($status === TaskStatus::SUCCESS) {
            $runId = $statusResult->getRunId();
            $dubResult = $client->dub->getDubbedRunInfoDubResultRunIdGet($runId);
            print_r($dubResult);
            break;
        } elseif ($status === TaskStatus::ERROR) {
            // message includes side, detail and nested agent facts.
            echo "Task failed: " . json_encode($statusResult->getMessage()) . "\n";
            break;
        }
    }

} catch (Exception $e) {
    echo 'Error: ', $e->getMessage(), PHP_EOL;
}
