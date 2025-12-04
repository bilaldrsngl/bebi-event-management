-- Önce mevcut foreign key'leri kaldır
ALTER TABLE tickets DROP FOREIGN KEY tickets_ibfk_1;
ALTER TABLE tickets DROP FOREIGN KEY tickets_ibfk_2;
ALTER TABLE ticket_purchases DROP FOREIGN KEY ticket_purchases_ibfk_1;
ALTER TABLE ticket_purchases DROP FOREIGN KEY ticket_purchases_ibfk_2;
ALTER TABLE events DROP FOREIGN KEY events_ibfk_1;

-- Yeni foreign key'leri ekle
ALTER TABLE tickets 
ADD CONSTRAINT tickets_event_fk 
FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT;

ALTER TABLE tickets 
ADD CONSTRAINT tickets_user_fk 
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT;

ALTER TABLE ticket_purchases 
ADD CONSTRAINT ticket_purchases_user_fk 
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT;

ALTER TABLE ticket_purchases 
ADD CONSTRAINT ticket_purchases_ticket_fk 
FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE RESTRICT;

ALTER TABLE events 
ADD CONSTRAINT events_category_fk 
FOREIGN KEY (category_id) REFERENCES event_categories(id) ON DELETE SET NULL; 