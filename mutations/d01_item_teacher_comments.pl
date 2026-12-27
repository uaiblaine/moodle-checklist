my $old = <<'OLD';
        $DB->delete_records('checklist_comment', ['itemid' => $itemid]);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "D01 did not match";
