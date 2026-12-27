my $old = <<'OLD';
            $DB->delete_records_list('checklist_check', 'id', array_keys($checks));

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "J07 did not match";
