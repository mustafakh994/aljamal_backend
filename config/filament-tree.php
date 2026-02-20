<?php

return [
    /**
     * Tree model fields (must match Category: parent_id, sort_order, name_ar)
     */
    'column_name' => [
        'order' => 'sort_order',
        'parent' => 'parent_id',
        'title' => 'name_ar',
    ],
    /**
     * Root categories use parent_id = null (not -1)
     */
    'default_parent_id' => null,
    /**
     * Tree model default children key name
     */
    'default_children_key_name' => 'children',
];
