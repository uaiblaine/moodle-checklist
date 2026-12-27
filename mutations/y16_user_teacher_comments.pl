my $old = <<'OLD';
                $DB->delete_records_select('checklist_comment', "itemid $isql AND userid = :userid", $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y16 did not match";
