<?php

namespace Bitrix\Main\ORM\Field;

class DatetimeField extends Field
{
    public function getDataType(): string
    {
        return 'datetime';
    }
}
