@extends('layouts.app')

@section('title', 'Business Application Status')
@section('page-heading', 'Business Application')

@section('content')
<div class="container py-4" style="max-width: 850px">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold mb-2">{{ $business->name }}</h1>
            <p class="text-muted">Business registration and approval</p>

            @if($business->approval_status === 'pending')
                <div class="alert alert-warning">
                    <strong>Application pending review</strong>
                    <p class="mb-0 mt-2">
                        Your business registration has been received.
                        You will be able to access billing and your workspace
                        after a Platform Administrator approves the application.
                    </p>
                </div>
            @elseif($business->approval_status === 'rejected')
                <div class="alert alert-danger">
                    <strong>Changes required before approval</strong>
                    <p class="mb-2 mt-2">
                        {{ $business->approval_rejection_reason ?: 'Please review your business details.' }}
                    </p>
                    <p class="mb-0">
                        Edit the permitted business details, then explicitly
                        resubmit your application for review.
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('business.profile.edit', ['business' => $business->slug]) }}"
                       class="btn btn-outline-primary">
                        Edit Business Details
                    </a>

                    <form method="POST"
                          action="{{ route('business.approval.resubmit', ['business' => $business->slug]) }}"
                          onsubmit="return confirm('Have you corrected the requested details and want to resubmit?')">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            Resubmit for Approval
                        </button>
                    </form>
                </div>
            @else
                <div class="alert alert-success">
                    Your business has been approved.
                </div>
                <a href="{{ route('business.subscription.index', ['business' => $business->slug]) }}"
                   class="btn btn-primary">
                    Continue to Subscription &amp; Billing
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
