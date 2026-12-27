my $old = <<'OLD';
                $DB->delete_records_select('checklist_comment_student', "itemid $isql AND usermodified = :userid", $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y17 did not match";
