-- migrate:up
CREATE TABLE reports (
    id                      BIGSERIAL PRIMARY KEY,
    reporter_id             BIGINT       NOT NULL REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    target_type             VARCHAR(16)  NOT NULL CHECK (target_type IN ('user', 'post', 'publication')),
    target_user_id          BIGINT       REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    target_post_id          BIGINT       REFERENCES comments (id) ON DELETE CASCADE ON UPDATE CASCADE,
    target_publication_id   BIGINT       REFERENCES publications (id) ON DELETE CASCADE ON UPDATE CASCADE,
    reason_code             VARCHAR(32)  NOT NULL,
    message                 VARCHAR(1000),
    status                  VARCHAR(16)  NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'solved', 'discarded')),
    created_at              TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    resolved_at             TIMESTAMPTZ,
    resolved_by             BIGINT       REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT reports_target_shape CHECK (
        (target_type = 'user'
            AND target_user_id IS NOT NULL
            AND target_post_id IS NULL
            AND target_publication_id IS NULL)
        OR
        (target_type = 'post'
            AND target_user_id IS NULL
            AND target_post_id IS NOT NULL
            AND target_publication_id IS NULL)
        OR
        (target_type = 'publication'
            AND target_user_id IS NULL
            AND target_post_id IS NULL
            AND target_publication_id IS NOT NULL)
    ),

    CONSTRAINT reports_not_self CHECK (
        target_user_id IS NULL OR target_user_id <> reporter_id
    ),

    CONSTRAINT reports_resolution CHECK (
        (status = 'open') = (resolved_at IS NULL)
    )
);

-- Один открытый репорт на пару «жалобщик + объект». После solved/discarded
-- пользователь может пожаловаться снова.
CREATE UNIQUE INDEX reports_open_target_uq
    ON reports (reporter_id, target_type, COALESCE(target_user_id, target_post_id, target_publication_id))
    WHERE status = 'open';

CREATE INDEX reports_status_type_created
    ON reports (status, target_type, created_at DESC);

CREATE INDEX reports_reporter_created
    ON reports (reporter_id, created_at DESC);

-- migrate:down
DROP TABLE IF EXISTS reports;
