my $old = <<'OLD';
            $DB->delete_records_list('checklist_comment', 'itemid', $itemids);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y11 did not match";
