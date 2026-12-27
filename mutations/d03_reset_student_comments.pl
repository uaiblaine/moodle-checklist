my $old = <<'OLD';
    $DB->delete_records_list('checklist_comment_student', 'itemid', $itemids);

    $sql
OLD
chop $old;
my $new = <<'NEW';

    $sql
NEW
chop $new;
s/\Q$old\E/$new/ or die "D03 did not match";
