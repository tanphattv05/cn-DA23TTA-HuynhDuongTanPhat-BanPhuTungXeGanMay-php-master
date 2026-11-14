-- Phase 24: customer <-> store chat. Import manually once, after backup.
-- Creates two new tables only; existing tables and data are not changed.
CREATE TABLE chat_conversations (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    customer_last_read_id INT(11) NOT NULL DEFAULT 0,
    admin_last_read_id INT(11) NOT NULL DEFAULT 0,
    last_message_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY chat_conversation_user (user_id),
    KEY chat_conversation_last (last_message_at),
    CONSTRAINT chat_conversation_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE chat_messages (
    id INT(11) NOT NULL AUTO_INCREMENT,
    conversation_id INT(11) NOT NULL,
    sender_role ENUM('customer','admin') NOT NULL,
    sender_id INT(11) DEFAULT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY chat_message_conversation (conversation_id, id),
    KEY chat_message_rate (conversation_id, sender_role, created_at),
    KEY chat_message_sender (sender_id, created_at),
    CONSTRAINT chat_message_conversation_fk FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE,
    CONSTRAINT chat_message_sender_fk FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
