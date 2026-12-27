my $old = <<'OLD';
        $DB->set_field_select('checklist_comment', 'commentby', 0, "itemid $itemsql AND commentby $usersql", $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y30 did not match";
