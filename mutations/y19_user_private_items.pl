my $old = <<'OLD';
                $DB->delete_records_select('checklist_item', 'checklist = :instanceid AND userid = :userid', $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y19 did not match";
