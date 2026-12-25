-- PopNote development seed data
-- Target: PostgreSQL 14+
-- This script never creates users or stores credentials.

DO $$
DECLARE
    seed_user_id BIGINT := 1;
BEGIN
    -- Change NULL to the ID of an active local user before running.
    IF seed_user_id IS NULL THEN
        RETURN;
    END IF;

    INSERT INTO notifications (
        recipient_user_id,
        type,
        title,
        message,
        related_entity_id,
        related_entity_type,
        action_url,
        metadata,
        is_read,
        created_at,
        read_at,
        expires_at
    )
    SELECT
        u.id,
        'development_fixture',
        'Development notification',
        'This notification was inserted by the local development seed script.',
        NULL,
        NULL,
        NULL,
        '{"source":"development_seed"}'::JSONB,
        FALSE,
        CURRENT_TIMESTAMP,
        NULL,
        NULL
    FROM users AS u
    WHERE u.id = seed_user_id
      AND u.is_active = TRUE;
END;
$$;