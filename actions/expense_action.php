<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/finance.php';
require_once BASE_PATH . '/includes/uploads.php';

initializeStorage();

require_once BASE_PATH . '/includes/auth.php';
requireAuth('../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php?page=expenses');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security verification failed. Please refresh and try again.');
    redirect('../index.php?page=expenses');
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'create_expense') {
    $date = trim((string)($_POST['date'] ?? date('Y-m-d')));
    if ($date === '') {
        $date = date('Y-m-d');
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $category = trim((string)($_POST['category'] ?? 'General Overhead'));
    $amountCents = max(0, toCents($_POST['amount'] ?? 0));
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $capitalized = ($phoneId !== '') && isset($_POST['capitalized']) && $_POST['capitalized'] === '1';
    $recordCashOut = isset($_POST['record_cash_out']) && $_POST['record_cash_out'] === '1';
    $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($title === '' || $amountCents <= 0) {
        setFlash('danger', 'Expense title and an amount greater than zero are required.');
        redirect('../index.php?page=expenses');
    }

    $linkedPhone = null;
    if ($phoneId !== '') {
        $linkedPhone = findRecordById('inventory', $phoneId);
        if ($linkedPhone === null) {
            setFlash('danger', 'Selected device was not found in inventory.');
            redirect('../index.php?page=expenses');
        }
    }

    $receiptPath = '';
    if (!empty($_FILES['receipt'])) {
        $receiptUpload = uploadReceiptFile($_FILES['receipt']);
        if ($receiptUpload['error'] !== null) {
            setFlash('warning', $receiptUpload['error']);
        } else {
            $receiptPath = $receiptUpload['path'];
        }
    }

    $expenseId = generateId('EXP');

    insertRecord('expenses', [
        'id'             => $expenseId,
        'phone_id'       => $phoneId,
        'transaction_id' => '',
        'date'           => $date,
        'title'          => $title,
        'category'       => $category,
        'amount_cents'   => $amountCents,
        'capitalized'    => $capitalized,
        'receipt_path'   => $receiptPath,
        'notes'          => $notes,
        'created_at'     => date('c'),
    ]);

    if ($linkedPhone !== null && $capitalized) {
        $currentAddExp = (int)($linkedPhone['additional_expenses_cents'] ?? 0);
        updateRecord('inventory', $phoneId, [
            'additional_expenses_cents' => $currentAddExp + $amountCents,
        ]);
    }

    if ($recordCashOut) {
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $expenseId,
            'date'           => $date,
            'direction'      => 'out',
            'amount_cents'   => $amountCents,
            'method'         => $paymentMethod,
            'reference'      => '',
            'notes'          => 'Expense: ' . $title,
            'created_at'     => date('c'),
        ]);
    }

    setFlash('success', 'Expense "' . $title . '" (' . formatMoney($amountCents) . ') logged.');
    redirect('../index.php?page=expenses');
}

if ($action === 'delete_expense') {
    $expenseId = trim((string)($_POST['expense_id'] ?? ''));
    $expense = $expenseId !== '' ? findRecordById('expenses', $expenseId) : null;

    if ($expense === null) {
        setFlash('danger', 'Expense record not found.');
        redirect('../index.php?page=expenses');
    }

    $phoneId = (string)($expense['phone_id'] ?? '');
    $wasCapitalized = !empty($expense['capitalized']);
    $amountCents = (int)($expense['amount_cents'] ?? 0);

    if ($phoneId !== '' && $wasCapitalized) {
        $phone = findRecordById('inventory', $phoneId);
        if ($phone !== null) {
            $currentAddExp = (int)($phone['additional_expenses_cents'] ?? 0);
            updateRecord('inventory', $phoneId, [
                'additional_expenses_cents' => max(0, $currentAddExp - $amountCents),
            ]);
        }
    }

    if (!empty($expense['receipt_path'])) {
        deleteReceiptFile((string)$expense['receipt_path']);
    }

    if (deleteRecord('expenses', $expenseId)) {
        setFlash('success', 'Expense deleted and linked unit cost basis adjusted.');
    } else {
        setFlash('danger', 'Unable to delete expense record.');
    }

    redirect('../index.php?page=expenses');
}

redirect('../index.php?page=expenses');