my $old = <<'OLD';
                $DB->delete_records_select('checklist_check', "item $isql AND userid = :userid", $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y15 did not match";
