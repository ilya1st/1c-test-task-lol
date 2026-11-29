<?php

namespace Bitrix\Main\ORM\Fields;

class StringField extends Field
{
    public function getDataType(): string
    {
        return 'string';
    }
}
