<?php

namespace Kirki\App\Services;

use Kirki\App\Models\Reference;

/**
 * Business logic for content manager reference rows (`kirki_cm_reference`).
 */
class ReferenceService
{
    /**
     * Get the ids of the posts that reference any of the given posts.
     *
     * @param int|array $ref_post_ids
     * @return int[]
     */
    public function get_post_ids_by_ref_post_ids($ref_post_ids)
    {
        $ids = array_map('intval', (array) $ref_post_ids);

        if (empty($ids)) {
            return [];
        }

        $post_ids = Reference::where_in('ref_post_id', $ids)->get()->pluck('post_id')->all();

        return array_values(array_unique(array_map('intval', $post_ids)));
    }

    /**
     * Get every reference row as a plain array of string values
     * (the shape that is written into exported templates).
     *
     * @return array<int, array<string, string>>
     */
    public function all_as_array()
    {
        return Reference::query()->get()->map(function ($reference) {
            return array_map('strval', $reference->to_array());
        })->all();
    }
}
