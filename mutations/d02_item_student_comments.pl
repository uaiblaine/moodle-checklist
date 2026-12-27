my $old = <<'OLD';
        $DB->delete_records('checklist_comment_student', ['itemid' => $itemid]);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "D02 did not match";
