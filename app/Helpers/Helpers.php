<?php

if (! function_exists('removeKeysRecursive')) {
    function removeKeysRecursive(array $array, array $keysToRemove): array
    {
        if (is_array($array) && count($array) > 0) {
            foreach ($array as $key => &$value) {
                // If current key needs to be removed, unset it
                if (in_array($key, $keysToRemove, true)) {
                    unset($array[$key]);

                    continue;
                }

                // If the value is an array, recurse into it
                if (is_array($value)) {
                    $value = removeKeysRecursive($value, $keysToRemove);
                }
            }
        }

        return $array;
    }
}
