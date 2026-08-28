<?php

namespace App\Enums;

enum InsuranceRequestStatus: string
{
    case Draft = 'draft';
    case PendingDocuments = 'pending_documents';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Issued = 'issued';
    case Cancelled = 'cancelled';
}