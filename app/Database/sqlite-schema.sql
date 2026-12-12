-- ============================================================
--  INVENTORY SYSTEM - SQLITE TABLES (same as database.sql, for SQLite)
--  Nothing to import: the app runs this by itself the first time it starts.
--  Keep it in step with database.sql when a column is added.
--  COLLATE NOCASE = capital letters do not matter, the way MySQL compares text.
-- ============================================================

CREATE TABLE UserTB (
    UserID   INTEGER PRIMARY KEY AUTOINCREMENT,
    Username TEXT COLLATE NOCASE NOT NULL UNIQUE,
    Password TEXT NOT NULL,
    Fullname TEXT COLLATE NOCASE NOT NULL,
    UserType TEXT COLLATE NOCASE NOT NULL,
    isActive INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE StockItemTB (
    ItemID       INTEGER PRIMARY KEY AUTOINCREMENT,
    ItemCode     TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    ItemName     TEXT COLLATE NOCASE NOT NULL,
    Category     TEXT COLLATE NOCASE NOT NULL,
    Unit         TEXT COLLATE NOCASE NOT NULL DEFAULT 'pcs',
    Qty          INTEGER NOT NULL DEFAULT 0,
    ReorderLevel INTEGER NOT NULL DEFAULT 0,
    InStockroom  INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE RequestTB (
    RequestID     INTEGER PRIMARY KEY AUTOINCREMENT,
    PRNumber      TEXT COLLATE NOCASE NOT NULL UNIQUE,
    UserID        INTEGER NOT NULL REFERENCES UserTB(UserID),
    DateRequested TEXT NOT NULL,
    Purpose             TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    RequestedByPosition TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    ApprovedBy          TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    ApprovedByPosition  TEXT COLLATE NOCASE NOT NULL DEFAULT ''
);

CREATE TABLE RequestDetailsTB (
    RequestDetailsID INTEGER PRIMARY KEY AUTOINCREMENT,
    RequestID        INTEGER NOT NULL REFERENCES RequestTB(RequestID),
    ItemID           INTEGER NOT NULL REFERENCES StockItemTB(ItemID),
    Source           TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    QtyRequested     INTEGER NOT NULL,
    UnitPrice        DECIMAL(12,2) NOT NULL DEFAULT 0,
    QuotedPrice      DECIMAL(12,2) NULL
);

CREATE TABLE OrderTB (
    OrderID      INTEGER PRIMARY KEY AUTOINCREMENT,
    RequestID    INTEGER NOT NULL REFERENCES RequestTB(RequestID),
    PONumber     TEXT COLLATE NOCASE NOT NULL UNIQUE,
    PODate       TEXT NOT NULL,
    SupplierName TEXT COLLATE NOCASE NOT NULL,
    SupplierAddress   TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    SupplierTIN       TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    SupplierTel       TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    SupplierSEC       TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    SupplierDTI       TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    ModeOfProcurement TEXT COLLATE NOCASE NOT NULL DEFAULT 'RFQ',
    Purpose           TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    QuoteNo        TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    QuoteDate      TEXT NULL,
    Terms          TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    NotedBy            TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    NotedByPosition    TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    ApprovedBy         TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    ApprovedByPosition TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    OrderStatus  TEXT COLLATE NOCASE NOT NULL DEFAULT 'Pending'
);

CREATE TABLE OrderDeliveryTB (
    OrderID         INTEGER PRIMARY KEY REFERENCES OrderTB(OrderID),
    PlaceOfDelivery TEXT COLLATE NOCASE NOT NULL DEFAULT 'Main Campus',
    TargetDelivery  TEXT NULL,
    DeliveryTerm    TEXT COLLATE NOCASE NOT NULL DEFAULT ''
);

CREATE TABLE DeliveryReceiptTB (
    DRID        INTEGER PRIMARY KEY AUTOINCREMENT,
    OrderID     INTEGER NOT NULL REFERENCES OrderTB(OrderID),
    DRNo        TEXT COLLATE NOCASE NOT NULL,
    DRDate      TEXT NOT NULL,
    DeliveredBy TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    Remarks     TEXT COLLATE NOCASE NULL,
    UserID      INTEGER NOT NULL REFERENCES UserTB(UserID),
    UNIQUE (OrderID, DRNo)
);

CREATE TABLE DeliveryReceiptDetailsTB (
    DRDetailsID  INTEGER PRIMARY KEY AUTOINCREMENT,
    DRID         INTEGER NOT NULL REFERENCES DeliveryReceiptTB(DRID),
    ItemID       INTEGER NOT NULL REFERENCES StockItemTB(ItemID),
    QtyDelivered INTEGER NOT NULL
);

CREATE TABLE AcceptanceTB (
    AcceptanceID   INTEGER PRIMARY KEY AUTOINCREMENT,
    OrderID        INTEGER NOT NULL REFERENCES OrderTB(OrderID),
    DRID           INTEGER NULL REFERENCES DeliveryReceiptTB(DRID),
    AcceptanceDate TEXT NOT NULL,
    DeliveryNo     TEXT COLLATE NOCASE NOT NULL DEFAULT '',
    Remarks        TEXT COLLATE NOCASE NULL,
    ReviewStatus   TEXT COLLATE NOCASE NOT NULL DEFAULT 'Pending',
    ReviewedBy     INTEGER NULL REFERENCES UserTB(UserID),
    ReviewedAt     TEXT NULL
);

CREATE TABLE AcceptanceDetailsTB (
    AcceptanceDetailsID INTEGER PRIMARY KEY AUTOINCREMENT,
    AcceptanceID        INTEGER NOT NULL REFERENCES AcceptanceTB(AcceptanceID),
    ItemID              INTEGER NOT NULL REFERENCES StockItemTB(ItemID),
    QtyAccepted         INTEGER NOT NULL,
    ItemCondition       TEXT COLLATE NOCASE NOT NULL DEFAULT 'Pending',
    DamageNote          TEXT COLLATE NOCASE NOT NULL DEFAULT ''   -- what is wrong with a Damaged line
);

CREATE TABLE WithdrawalTB (
    WithdrawalID INTEGER PRIMARY KEY AUTOINCREMENT,
    UserID       INTEGER NOT NULL REFERENCES UserTB(UserID),
    ReleasedBy   INTEGER NULL REFERENCES UserTB(UserID),
    ReleaseDate  TEXT NOT NULL,
    Purpose      TEXT COLLATE NOCASE NOT NULL DEFAULT 'Office use'
);

CREATE TABLE WithdrawalDetailsTB (
    WithdrawalDetailsID INTEGER PRIMARY KEY AUTOINCREMENT,
    WithdrawalID        INTEGER NOT NULL REFERENCES WithdrawalTB(WithdrawalID),
    ItemID              INTEGER NOT NULL REFERENCES StockItemTB(ItemID),
    QtyReleased         INTEGER NOT NULL,
    StockBefore         INTEGER NULL
);

CREATE TABLE RestockTB (
    RestockID   INTEGER PRIMARY KEY AUTOINCREMENT,
    ItemID      INTEGER NOT NULL REFERENCES StockItemTB(ItemID),
    UserID      INTEGER NOT NULL REFERENCES UserTB(UserID),
    QtyAdded    INTEGER NOT NULL,
    Note        TEXT COLLATE NOCASE NULL,
    RestockDate TEXT NOT NULL
);

-- MySQL indexes foreign keys by itself; SQLite does not.
CREATE INDEX ix_request_user       ON RequestTB(UserID);
CREATE INDEX ix_requestd_request   ON RequestDetailsTB(RequestID);
CREATE INDEX ix_requestd_item      ON RequestDetailsTB(ItemID);
CREATE INDEX ix_order_request      ON OrderTB(RequestID);
CREATE INDEX ix_drd_dr             ON DeliveryReceiptDetailsTB(DRID);
CREATE INDEX ix_drd_item           ON DeliveryReceiptDetailsTB(ItemID);
CREATE INDEX ix_acceptance_order   ON AcceptanceTB(OrderID);
CREATE INDEX ix_acceptance_dr      ON AcceptanceTB(DRID);
CREATE INDEX ix_acceptd_acceptance ON AcceptanceDetailsTB(AcceptanceID);
CREATE INDEX ix_acceptd_item       ON AcceptanceDetailsTB(ItemID);
CREATE INDEX ix_withdrawal_user    ON WithdrawalTB(UserID);
CREATE INDEX ix_withdrawd_slip     ON WithdrawalDetailsTB(WithdrawalID);
CREATE INDEX ix_withdrawd_item     ON WithdrawalDetailsTB(ItemID);
CREATE INDEX ix_restock_item       ON RestockTB(ItemID);

-- First login: admin / admin123. Change the password after signing in.
INSERT INTO UserTB (Username, Password, Fullname, UserType, isActive) VALUES
('admin', '$2y$10$ML6qgY22hLCin76QC030TuA9xu2yUlfelOLagG9GpddFD4QO7LNv2', 'System Administrator', 'Admin', 1);
