<?php

return function () {
    $config = Deptrac\Config\loader::fromYamlFile(__DIR__.'/deptrac.yaml');
    return $config;
};
