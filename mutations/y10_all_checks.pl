my $old = <<'OLD';
            $DB->delete_records_list('checklist_check', 'item', $itemids);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y10 did not match";
