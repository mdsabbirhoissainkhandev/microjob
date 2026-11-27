<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case Deposit           = 'deposit';
    case EscrowLock        = 'escrow_lock';
    case EscrowRelease     = 'escrow_release';
    case Commission        = 'commission';
    case WithdrawalRequest = 'withdrawal_request';
    case WithdrawalComplete = 'withdrawal_complete';
    case WithdrawalReject  = 'withdrawal_reject';
    case WithdrawalHold    = 'withdrawal_hold';
    case WithdrawalRefund  = 'withdrawal_refund';
    case WithdrawalSettle  = 'withdrawal_settle';
    case Refund            = 'refund';
    case DisputeResolution = 'dispute_resolution';
    case RewardCredit      = 'reward_credit';

    const DEPOSIT             = self::Deposit;
    const ESCROW_LOCK         = self::EscrowLock;
    const ESCROW_RELEASE      = self::EscrowRelease;
    const COMMISSION          = self::Commission;
    const WITHDRAWAL_REQUEST  = self::WithdrawalRequest;
    const WITHDRAWAL_COMPLETE = self::WithdrawalComplete;
    const WITHDRAWAL_REJECT   = self::WithdrawalReject;
    const WITHDRAWAL_HOLD     = self::WithdrawalHold;
    const WITHDRAWAL_REFUND   = self::WithdrawalRefund;
    const WITHDRAWAL_SETTLE   = self::WithdrawalSettle;
    const REFUND              = self::Refund;
    const DISPUTE_RESOLUTION  = self::DisputeResolution;
    const REWARD_CREDIT       = self::RewardCredit;
}
