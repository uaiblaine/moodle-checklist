my $old = <<'OLD';
            $DB->delete_records('checklist_comp_notification', ['checklistid' => $cm->instance, 'userid' => $userid]);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y20 did not match";
