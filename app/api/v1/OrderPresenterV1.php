<?php

namespace app\api\v1;

class OrderPresenterV1
{
    public static function presenter(array $order): array
    {
        // La v1 conserve les noms et les types venant du modèle.
        return $order;
    }
}
