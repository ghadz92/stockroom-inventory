<?php

/** A withdrawal's number as people see it: 12 -> "WD-0012" (the slip's ID, zero-padded). */
function wd_no(int|string $id): string
{
    return 'WD-' . str_pad((string) (int) $id, 4, '0', STR_PAD_LEFT);
}
