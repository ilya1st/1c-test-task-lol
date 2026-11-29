<?php

namespace Bitrix\Main\ORM\Fields;

class IntegerField extends Field
{
    public function getDataType(): string
    {
        return 'int';
    }
}
