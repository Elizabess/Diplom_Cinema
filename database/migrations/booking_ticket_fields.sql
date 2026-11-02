ALTER TABLE tickets
    ADD COLUMN price DECIMAL(10,2) NULL AFTER status,
    ADD COLUMN booking_request CHAR(64) NULL AFTER price,
    ADD INDEX idx_tickets_request (
        screening_id,
        booking_request
    );