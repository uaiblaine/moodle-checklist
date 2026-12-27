my $old = <<'OLD';
        $DB->delete_records('checklist_comp_notification', ['checklistid' => $cm->instance]);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y14 did not match";
