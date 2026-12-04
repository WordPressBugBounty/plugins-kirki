<?php

namespace Kirki\App\Supports;

defined('ABSPATH') || exit;

use Kirki\App\Constants\GlobalDataKeys;
use Kirki\App\Supports\Facades\GlobalData;
use Kirki\Framework\Sanitizer;

use function Kirki\App\get_request_header;
use function Kirki\App\is_falsy;

class EditorPreview
{
    protected static function has_token()
    {
        return !empty(static::get_token_from_header()) || !empty(static::get_token_from_query_param());
    }

    public static function has_valid_token()
    {
        if (!static::has_token()) {
            return false;
        }

        $status = GlobalData::get(GlobalDataKeys::EDITOR_READ_ONLY_ACCESS_STATUS);

        if (is_falsy($status)) {
            return false;
        }

        $editor_read_only_access_token = GlobalData::get(GlobalDataKeys::EDITOR_READ_ONLY_ACCESS_TOKEN);

        if (!$editor_read_only_access_token) {
            return false;
        }

        return $editor_read_only_access_token === static::get_token_from_header() || $editor_read_only_access_token === static::get_token_from_query_param();
    }

    public static function get_token_from_query_param()
    {
        $value = filter_input(INPUT_GET, 'editor-preview-token');

        return Sanitizer::apply_rule($value, Sanitizer::TEXT);
    }

    public static function get_token_from_header()
    {
        return get_request_header('Editor-Preview-Token');
    }
}