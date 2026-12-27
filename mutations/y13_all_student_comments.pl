my $old = <<'OLD';
            $DB->delete_records_list('checklist_comment_student', 'itemid', $itemids);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y13 did not match";
