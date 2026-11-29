<?php

namespace Bitrix\Main\ORM\Fields;

class DatetimeField extends Field
{
    public function getDataType(): string
    {
        return 'datetime';
    }
}
