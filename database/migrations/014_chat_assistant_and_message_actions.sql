-- =============================================================
--  Migration 014 — Crab Assistant (support chatbot) + reply / edit / delete messages
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\014_chat_assistant_and_message_actions.sql
--
--  - sender_role 'bot': automatic replies from the Crab Assistant in support chats (sender_id 0).
--  - options:     the buttons a bot message offers (JSON list of {key, label, message, ...}).
--  - bot_kind:    what the bot message was (greeting / answer / handoff / closed), to decide the next reply.
--  - reply_to_id: the message this one replies to (shown as a quote).
--  - edited_at / deleted_at: edits within 15 minutes; deletes keep the row but hide the text.
-- =============================================================
USE crab_db;

ALTER TABLE chat_messages
  MODIFY sender_role ENUM('passenger','driver','admin','bot') NOT NULL,
  ADD COLUMN reply_to_id INT UNSIGNED NULL AFTER body,
  ADD COLUMN options     TEXT         NULL AFTER reply_to_id,
  ADD COLUMN bot_kind    VARCHAR(20)  NULL AFTER options,
  ADD COLUMN edited_at   DATETIME     NULL AFTER created_at,
  ADD COLUMN deleted_at  DATETIME     NULL AFTER edited_at,
  ADD CONSTRAINT fk_msg_reply FOREIGN KEY (reply_to_id) REFERENCES chat_messages(id) ON DELETE SET NULL,
  ADD INDEX idx_msg_changed (conversation_id, edited_at, deleted_at);
