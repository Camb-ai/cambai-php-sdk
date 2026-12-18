# # EndToEndDubbingRequestPayload

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**project_name** | **string** |  | [optional]
**project_description** | **string** |  | [optional]
**folder_id** | **int** |  | [optional]
**video_url** | **string** |  |
**source_language** | [**\Camb.ai\Model\Languages**](Languages.md) |  |
**target_language** | [**\Camb.ai\Model\Languages**](Languages.md) |  | [optional]
**target_languages** | [**\Camb.ai\Model\Languages[]**](Languages.md) |  | [optional]
**selected_audio_tracks** | **int[]** |  | [optional]
**add_output_as_an_audio_track** | **bool** |  | [optional]
**chosen_dictionaries** | **int[]** |  | [optional]
**ai_optimization** | **bool** |  | [optional]
**mode** | **string** | `standard` or `agentic`. Omit for the standard pipeline. | [optional]
**prompt** | **string** | Optional direction for the agent, used only in `agentic` mode. Added to the target-language instruction, not a replacement for it. | [optional]

Agentic mode requires `target_language` or `target_languages`; omitting both returns HTTP 400. All other existing options keep their meaning. Unset `mode` and `prompt` are omitted from requests; the server defaults to `standard`.

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
