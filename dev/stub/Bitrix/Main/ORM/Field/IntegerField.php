<?php

namespace Bitrix\Main\ORM\Field;

class IntegerField extends Field
{
    public function getDataType(): string
    {
        return 'int';
    }
}
