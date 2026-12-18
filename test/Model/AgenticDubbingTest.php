<?php

namespace Camb\Ai\Test\Model;

use Camb\Ai\Api\DubApi;
use Camb\Ai\Model\EndToEndDubbingRequestPayload;
use Camb\Ai\Model\OrchestratorPipelineResult;
use Camb\Ai\ObjectSerializer;
use PHPUnit\Framework\TestCase;

class AgenticDubbingTest extends TestCase
{
    public function testUnsetFieldsAreOmitted()
    {
        $payload = new EndToEndDubbingRequestPayload(['video_url' => 'https://example.com/video.mp4']);
        $wire = (array) ObjectSerializer::sanitizeForSerialization($payload);
        self::assertArrayNotHasKey('mode', $wire);
        self::assertArrayNotHasKey('prompt', $wire);
        self::assertSame('https://example.com/video.mp4', $wire['video_url']);
    }

    public function testConstructorAndSettersSerializeAgenticOptions()
    {
        $prompt = "Keep the tone formal. Preserve café and names.\nDo not shorten.";
        $constructed = new EndToEndDubbingRequestPayload(['mode' => 'agentic', 'prompt' => $prompt]);
        $set = new EndToEndDubbingRequestPayload();
        self::assertSame($set, $set->setMode(EndToEndDubbingRequestPayload::MODE_AGENTIC));
        self::assertSame($set, $set->setPrompt($prompt));
        self::assertSame('agentic', $set->getMode());
        self::assertSame($prompt, $set->getPrompt());
        self::assertEquals(
            ObjectSerializer::sanitizeForSerialization($constructed),
            ObjectSerializer::sanitizeForSerialization($set)
        );
        $wire = (array) ObjectSerializer::sanitizeForSerialization($set);
        self::assertSame('agentic', $wire['mode']);
        self::assertSame($prompt, $wire['prompt']);
    }

    public function testNewFieldsDeserializeThroughModelMetadata()
    {
        $payload = ObjectSerializer::deserialize(
            (object) ['mode' => 'agentic', 'prompt' => 'Keep names.'],
            EndToEndDubbingRequestPayload::class,
            []
        );
        self::assertSame('agentic', $payload->getMode());
        self::assertSame('Keep names.', $payload->getPrompt());
    }

    public function testCreateRequestIncludesOnlyExplicitAgenticFields()
    {
        $api = new DubApi();
        $payload = new EndToEndDubbingRequestPayload(['video_url' => 'https://example.com/video.mp4']);
        $standard = $api->endToEndDubbingDubPostRequest($payload);
        $wire = json_decode((string) $standard->getBody(), true);
        self::assertArrayNotHasKey('mode', $wire);
        self::assertArrayNotHasKey('prompt', $wire);
        $payload->setMode('agentic')->setPrompt('Keep names.');
        $agentic = $api->endToEndDubbingDubPostRequest($payload);
        $wire = json_decode((string) $agentic->getBody(), true);
        self::assertSame('agentic', $wire['mode']);
        self::assertSame('Keep names.', $wire['prompt']);
        self::assertSame('POST', $agentic->getMethod());
        self::assertSame('/apis/dub', $agentic->getUri()->getPath());
    }

    public function testExplicitStandardAndEmptyPromptAreNotDropped()
    {
        $payload = new EndToEndDubbingRequestPayload();
        $payload->setMode(EndToEndDubbingRequestPayload::MODE_STANDARD)->setPrompt('');
        $wire = (array) ObjectSerializer::sanitizeForSerialization($payload);
        self::assertSame('standard', $wire['mode']);
        self::assertSame('', $wire['prompt']);
    }

    public function testExplicitNullPromptMatchesNullableModelConvention()
    {
        $payload = new EndToEndDubbingRequestPayload(['prompt' => null]);
        self::assertTrue($payload->isNullableSetToNull('prompt'));
        self::assertArrayHasKey('prompt', (array) ObjectSerializer::sanitizeForSerialization($payload));
        $payload->setPrompt('Keep names.');
        self::assertFalse($payload->isNullableSetToNull('prompt'));
        $payload->setPrompt(null);
        self::assertNull(((array) ObjectSerializer::sanitizeForSerialization($payload))['prompt']);
    }

    public function testInvalidModeSetterIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        (new EndToEndDubbingRequestPayload())->setMode('invalid');
    }

    public function testNullModeSetterIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        (new EndToEndDubbingRequestPayload())->setMode(null);
    }

    public function testInvalidConstructorModeIsReported()
    {
        $payload = new EndToEndDubbingRequestPayload(['mode' => 'invalid']);
        self::assertStringContainsString("for 'mode'", implode('\n', $payload->listInvalidProperties()));
        self::assertFalse($payload->valid());
    }

    public function testAgentTaskIdIsPreservedInPollingPath()
    {
        $taskId = 'agent_00000000-0000-0000-0000-000000000001';
        $request = (new DubApi())->getEndToEndDubbingStatusDubTaskIdGetRequest($taskId);
        self::assertSame('/apis/dub/' . $taskId, $request->getUri()->getPath());
    }

    public function testStructuredMessageDeserializesWithoutLosingNestedFields()
    {
        // Isolate message decoding from existing generated enum class-name mappings.
        $message = (object) [
            'side' => 'agent',
            'detail' => 'stopped without output',
            'agent' => (object) ['agent' => (object) ['turnRunning' => false], 'runs' => []],
        ];
        $result = ObjectSerializer::deserialize(
            (object) ['run_id' => 123, 'message' => $message],
            OrchestratorPipelineResult::class,
            []
        );
        self::assertSame(123, $result->getRunId());
        self::assertSame($message, $result->getMessage());
        self::assertSame('agent', $result->getMessage()->side);
        self::assertFalse($result->getMessage()->agent->agent->turnRunning);
    }

    public function testLegacyStringAndNullMessagesRemainSupported()
    {
        foreach (['Processing', null] as $message) {
            $result = ObjectSerializer::deserialize(
                (object) ['message' => $message],
                OrchestratorPipelineResult::class,
                []
            );
            self::assertSame($message, $result->getMessage());
        }
    }
}
