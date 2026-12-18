# # OrchestratorPipelineResult

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**status** | [**\Camb.ai\Model\TaskStatus**](TaskStatus.md) |  |
**run_id** | **int** |  | [optional]
**exception_reason** | [**\Camb.ai\Model\ExceptionReason**](ExceptionReason.md) |  | [optional]
**message** | **mixed** | Agentic status includes an object with `side` (`agent`, `run`, or null), `detail` and nested `agent` facts. Legacy string and null messages are also supported. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
