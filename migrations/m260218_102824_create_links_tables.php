<?php

use yii\db\Migration;

class m260218_102824_create_links_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('links', [
            'id' => $this->primaryKey(),
            'original_url' => $this->string(500)->notNull(),
            'short_code' => $this->string(50)->notNull()->unique(),
            'qr_code' => $this->string(255)->null(),
            'created_at' => $this->integer()->notNull(),
            'clicks' => $this->integer()->defaultValue(0),
        ]);

        $this->createIndex('idx-links-short_code', 'links', 'short_code');
        $this->createIndex('idx-links-created_at', 'links', 'created_at');

        $this->createTable('link_logs', [
            'id' => $this->primaryKey(),
            'link_id' => $this->integer()->notNull(),
            'ip_address' => $this->string(45)->notNull(),
            'user_agent' => $this->string(500)->null(),
            'clicked_at' => $this->integer()->notNull(),
        ]);

        $this->addForeignKey(
            'fk-link_logs-link_id',
            'link_logs',
            'link_id',
            'links',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-link_logs-link_id', 'link_logs');
        $this->dropTable('link_logs');
        $this->dropTable('links');
    }
}
