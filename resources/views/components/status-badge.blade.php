@props(['status'])

@php
    $map = [
        'Active' => 'success',
        'Approved' => 'success',
        'Verified' => 'success',
        'Eligible' => 'success',
        'Completed' => 'success',
        'Competent' => 'success',
        'Issued' => 'success',
        'Released' => 'success',
        'Present' => 'success',
        'Normal' => 'success',
        'Ready for Trainer Review' => 'success',
        'Allocate' => 'success',
        'Accepted' => 'success',
        'Valid' => 'success',
        'Resolved' => 'success',
        'Promoted' => 'success',

        'Open for Application' => 'primary',
        'Ongoing' => 'primary',
        'Enrolled' => 'primary',
        'Submitted' => 'primary',
        'Scheduled' => 'primary',
        'Referred' => 'primary',

        'Pending Approval' => 'warning text-dark',
        'Pending' => 'warning text-dark',
        'Under Review' => 'warning text-dark',
        'Under Evaluation' => 'warning text-dark',
        'Waitlisted' => 'warning text-dark',
        'Waitlist' => 'warning text-dark',
        'Waiting' => 'warning text-dark',
        'Late' => 'warning text-dark',
        'Watch' => 'warning text-dark',
        'Warning' => 'warning text-dark',
        'Requirements Incomplete' => 'warning text-dark',
        'Incomplete' => 'warning text-dark',
        'Incomplete Records' => 'warning text-dark',
        'Resubmission Required' => 'warning text-dark',
        'Returned for Revision' => 'warning text-dark',
        'Additional Training Recommended' => 'warning text-dark',
        'Flagged' => 'warning text-dark',
        'Draft Recommendation' => 'info text-dark',

        'Excused' => 'info text-dark',
        'Enrollment Closed' => 'secondary',
        'Draft' => 'secondary',
        'Archived' => 'secondary',
        'False Positive' => 'secondary',
        'Unallocated' => 'secondary',
        'Overridden' => 'info text-dark',

        'Inactive' => 'danger',
        'Rejected' => 'danger',
        'Ineligible' => 'danger',
        'Cancelled' => 'danger',
        'Withdrawn' => 'danger',
        'Absent' => 'danger',
        'Attention Required' => 'danger',
        'Not Yet Competent' => 'danger',
        'Declined' => 'danger',
        'Confirmed Duplicate' => 'danger',
        'Revoked' => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
@endphp

<span {{ $attributes->merge(['class' => 'badge rounded-pill bg-'.$cls]) }}>
    {{ $status }}
</span>
