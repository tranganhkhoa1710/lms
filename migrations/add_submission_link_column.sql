-- Add submission link column to bai_tap table
ALTER TABLE bai_tap ADD COLUMN duong_dan_nop VARCHAR(500) NULL DEFAULT NULL COMMENT 'Link nộp bài (Google Drive, OneDrive, etc)';
