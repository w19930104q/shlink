<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Builder\ClassMetadataBuilder;
use Doctrine\ORM\Mapping\ClassMetadata;

return static function (ClassMetadata $metadata, array $emConfig): void {
    $builder = new ClassMetadataBuilder($metadata);

    $builder->setTable('tag_renames')
            ->setCustomRepositoryClass(Tag\Repository\TagRenameRepository::class);

    $builder
        ->createField('id', Types::BIGINT)
        ->columnName('id')
        ->makePrimaryKey()
        ->generatedValue('IDENTITY')
        ->option('unsigned', true)
        ->build();

    fieldWithUtf8Charset($builder->createField('oldName', Types::STRING), $emConfig)
        ->columnName('old_name')
        ->build();

    fieldWithUtf8Charset($builder->createField('newName', Types::STRING), $emConfig)
        ->columnName('new_name')
        ->build();

    $builder
        ->createField('createdAt', Types::DATETIME_IMMUTABLE)
        ->columnName('created_at')
        ->build();

    $builder->addIndex(['old_name'], 'IDX_tag_renames_old_name');
    $builder->addIndex(['new_name'], 'IDX_tag_renames_new_name');
};
