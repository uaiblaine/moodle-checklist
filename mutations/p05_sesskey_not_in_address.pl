my $old = <<'OLD';
M.cfg.wwwroot + '/mod/checklist/updatechecks.php';
OLD
chop $old;
my $new = <<'NEW';
M.cfg.wwwroot + '/mod/checklist/updatechecks.php?' + params.toString();
NEW
chop $new;
s/\Q$old\E/$new/ or die "P05 did not match";
