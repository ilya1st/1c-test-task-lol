<?php

namespace Bitrix\Main\ORM\Field;

class StringField extends Field
{
    public function getDataType(): string
    {
        return 'string';
    }
}
