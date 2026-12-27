my $old = <<'OLD';
min(optional_param('perpage', CHECKLIST_PERPAGE, PARAM_INT), CHECKLIST_MAX_PERPAGE)
OLD
chop $old;
my $new = <<'NEW';
optional_param('perpage', CHECKLIST_PERPAGE, PARAM_INT)
NEW
chop $new;
s/\Q$old\E/$new/ or die "P02 did not match";
